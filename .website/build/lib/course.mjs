import { readFileSync, readdirSync } from 'node:fs';
import path from 'node:path';
import { parseFrontMatter } from './frontmatter.mjs';
import { escapeHtml as esc } from './template.mjs';

const ORDERED_SLUG = /^\d{2}-[a-z0-9]+(?:-[a-z0-9]+)*$/;
const LEVELS = ['Beginner', 'Intermediate', 'Advanced'];

export function loadCourse(dir, version) {
	const modules = JSON.parse(readFileSync(path.join(dir, 'course.json'), 'utf8'));
	if (!Array.isArray(modules) || !modules.length) throw new Error('course.json must list modules');
	const moduleIds = new Set();
	const lessons = [];
	const byPath = new Map();

	for (const module of modules) {
		const { id, title, level } = module;
		if (typeof id !== 'string' || !ORDERED_SLUG.test(id) || typeof title !== 'string' || !title ||
			!LEVELS.includes(level) || moduleIds.has(id)) {
			throw new Error(`Invalid or duplicate course module: ${id}`);
		}
		moduleIds.add(id);
		const files = readdirSync(path.join(dir, id)).filter((file) => file.endsWith('.md')).sort();
		if (!files.length) throw new Error(`No lessons in ${id}`);
		module.lessons = files.map((name, position) => {
			const file = path.join(dir, id, name);
			const slug = path.basename(name, '.md');
			const { data, body } = parseFrontMatter(readFileSync(file, 'utf8'));
			const url = `/learn/${id}/${slug.slice(3)}/`;
			const minutes = Number(data.minutes);
			const fail = (reason) => { throw new Error(`${id}/${name}: ${reason}`); };

			if (!ORDERED_SLUG.test(slug) || byPath.has(url)) fail('invalid or duplicate lesson URL');
			if (typeof data.title !== 'string' || !data.title || data.module !== id || data.level !== level) {
				fail('expected a title and matching module and level');
			}
			if (typeof data.minutes !== 'string' || !/^[1-9]\d*$/.test(data.minutes) ||
				!Number.isSafeInteger(minutes)) fail('minutes must be a positive integer');
			if (typeof data.since !== 'string' || !/^\d+\.\d+\.\d+$/.test(data.since) ||
				data.since.localeCompare(version, 'en', { numeric: true }) > 0) {
				fail('since must name a released version');
			}
			for (const key of ['objectives', 'prerequisites', 'docs']) {
				if (!Array.isArray(data[key]) || data[key].some((value) => typeof value !== 'string' || !value.trim())) {
					fail(`${key} must be an array of nonempty strings`);
				}
			}
			if (!data.objectives.length) fail('add at least one learning objective');
			for (const prerequisite of data.prerequisites) {
				if (!byPath.has(prerequisite)) fail(`prerequisite must be an earlier lesson: ${prerequisite}`);
			}
			if (data.docs.some((link) => !link.startsWith('/docs/'))) fail('docs links must point to /docs/');

			const lesson = {
				module, name, position, ordinal: lessons.length, body,
				data: { ...data, minutes, path: url, styles: 'lesson' },
			};
			lessons.push(lesson);
			byPath.set(url, lesson);
			return lesson;
		});
	}
	return { modules, lessons, byPath };
}

const link = (url, title) => `<a href="${esc(url)}">${esc(title)}</a>`;

function referenceLabel(url) {
	const [route, anchor] = url.split('#');
	if (route === '/docs/hooks/') return anchor || 'Hooks reference';
	if (route === '/docs/') return 'PHP API reference';
	const file = route.split('/').filter(Boolean).at(-1).replace(/\.html$/, '');
	const symbol = file.replace(/^Formwright-/, 'Formwright\\').replaceAll('-', '_');
	return anchor?.startsWith('method_') ? `${symbol}::${anchor.slice(7)}()` : symbol;
}

export function courseIndex(course) {
	return course.modules.map(({ id, title, level, lessons }) => `
		<section class="card card--outlined course-module" id="${esc(id)}">
			<div class="course-module__head">
				<h2>${esc(title)}</h2>
				<span class="chip chip--${level.toLowerCase()}">${level}</span>
			</div>
			<ol class="course-module__lessons">${lessons.map(({ data }) =>
				`<li>${link(data.path, data.title)} <span>${data.minutes} min</span></li>`
			).join('')}</ol>
		</section>`).join('');
}

export function lessonTemplateVars(course, lesson, source, md) {
	const { data, module, position, ordinal } = lesson;
	const headings = [['what-you-will-learn', 'What you will learn', 'h2'], ['before-you-start', 'Before you start', 'h2']];
	const ids = new Set(headings.map(([id]) => id));
	const env = {};
	const tokens = md.parse(source, env);

	for (const [i, token] of tokens.entries()) {
		if (token.type !== 'heading_open') continue;
		const title = tokens[i + 1].children
			.filter(({ type }) => ['text', 'code_inline', 'image'].includes(type))
			.map(({ content }) => content).join('');
		const slug = title.toLowerCase().replace(/[^\p{L}\p{N}]+/gu, '-').replace(/^-|-$/g, '') || 'section';
		let id = slug;
		for (let suffix = 2; ids.has(id); suffix++) id = `${slug}-${suffix}`;
		ids.add(id);
		token.attrSet('id', id);
		headings.push([id, title, token.tag]);
	}

	const siblingLink = (sibling, direction) => {
		if (!sibling) return '';
		return `<a class="lesson-pagination__link" rel="${direction === 'Previous' ? 'prev' : 'next'}" href="${esc(sibling.data.path)}"><span>${direction} lesson</span>${esc(sibling.data.title)}</a>`;
	};

	return {
		module_title: module.title,
		module_id: module.id,
		level: data.level,
		level_class: data.level.toLowerCase(),
		minutes: data.minutes,
		since: data.since,
		position: position + 1,
		module_total: module.lessons.length,
		module_nav: course.modules.map((item) => {
			const members = item === module ? `<ol>${item.lessons.map(({ data: member }) =>
				`<li><a href="${esc(member.path)}"${member === data ? ' aria-current="page"' : ''}>${esc(member.title)}</a></li>`
			).join('')}</ol>` : '';
			return `<li>${link(`/learn/#${item.id}`, item.title)}${members}</li>`;
		}).join(''),
		stepper: module.lessons.map((item, i) =>
			`<li${i < position ? ' class="is-done"' : i === position ? ' aria-current="step"' : ''}><span class="stepper__bar" aria-hidden="true"></span><span class="visually-hidden">${esc(item.data.title)}</span></li>`
		).join(''),
		objectives: data.objectives.map((text) => `<li>${esc(text)}</li>`).join(''),
		prerequisites: data.prerequisites.length
			? `<ul>${data.prerequisites.map((url) => `<li>${link(url, course.byPath.get(url).data.title)}</li>`).join('')}</ul>`
			: '<p>You can start here.</p>',
		lesson_body: md.renderer.render(tokens, md.options, env),
		docs_links: data.docs.length ? `<ul>${data.docs.map((url) => `<li>${link(url, referenceLabel(url))}</li>`).join('')}</ul>` : '',
		toc: headings.map(([id, title, tag]) => `<li${tag === 'h2' ? '' : ' class="lesson-toc__subheading"'}>${link(`#${encodeURIComponent(id)}`, title)}</li>`).join(''),
		previous: siblingLink(course.lessons[ordinal - 1], 'Previous'),
		next: siblingLink(course.lessons[ordinal + 1], 'Next'),
	};
}
