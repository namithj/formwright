import { execFileSync } from 'node:child_process';
import { fileURLToPath } from 'node:url';
import MarkdownIt from 'markdown-it';
import { escapeHtml as esc } from './lib/template.mjs';

const markdown = new MarkdownIt();
const scanner = fileURLToPath(new URL('./lib/read-hooks.php', import.meta.url));

function parseDocBlock(source) {
	const lines = source.slice(3, -2).split(/\r?\n/)
		.map((line) => line.replace(/^\s*\* ?/, '').trimEnd()).join('\n').trim();
	const [description, ...tags] = lines.split(/\n(?=@\w)/);
	const params = tags.map((tag) => /^@param\s+(.+?)\s+(\$\w+)\s*(.*)$/.exec(tag.replace(/\s+/g, ' ')))
		.filter(Boolean).map(([, type, name, text]) => ({ type, name, text }));
	const since = tags.map((tag) => /^@since\s+(\S+)/.exec(tag)).find(Boolean)?.[1];
	return { description, params, since };
}

export function hookReference(plugin, version) {
	const hooks = JSON.parse(execFileSync(process.env.PHP ?? 'php', [scanner, plugin], { encoding: 'utf8' }))
		.map((hook) => ({ ...hook, details: hook.doc ? parseDocBlock(hook.doc) : null }))
		.sort((a, b) => a.name.localeCompare(b.name));
	const byName = Object.groupBy(hooks, (hook) => hook.name);

	const detail = ({ kind, file, line, details }) => {
		const source = `https://github.com/namithj/formwright/blob/v${encodeURIComponent(version)}/${file.split('/').map(encodeURIComponent).join('/')}#L${line}`;
		const release = details?.since ? `Since ${esc(details.since)}` : 'Version pending';
		const params = details?.params.length ? `
			<h3>Parameters</h3>
			<dl class="docs__parameters">${details.params.map(({ name, type, text }) =>
				`<dt><code>${esc(name)}</code> <code>${esc(type)}</code></dt><dd>${markdown.renderInline(text)}</dd>`).join('')}</dl>` : '';
		return `
			<p class="docs__source">${kind} · ${release} · <a href="${source}"><code>${esc(file)}:${line}</code></a></p>
			${details ? markdown.render(details.description) : '<p>Documentation pending for this hook.</p>'}
			${params}`;
	};

	const location = ({ name, file, line }) => `${file}:${line} ${name}`;
	return {
		missing: hooks.filter((hook) => !hook.details).map(location),
		missingSince: hooks.filter((hook) => hook.details && !hook.details.since).map(location),
		page: {
			file: 'hooks.html',
			generated: true,
			data: {
				title: 'Formwright hooks reference',
				description: 'WordPress actions and filters available in Formwright, with parameters and source links.',
				path: '/docs/hooks/',
				styles: 'docs',
			},
			body: `
<div class="wrap docs">
	<nav class="docs__links" aria-label="Documentation">
		<a href="/docs/">PHP API</a>
		<a href="/docs/hooks/" aria-current="page">Hooks</a>
		<a href="/learn/">Learn</a>
	</nav>
	<h1>Formwright hooks reference</h1>
	<p class="lede">WordPress actions and filters in Formwright ${esc(version)}.</p>
	<nav aria-label="Hooks">
		<ul class="docs__symbols">${Object.entries(byName).map(([name, calls]) =>
			`<li><a href="#${name}"><code>${name}</code></a> <span>${calls[0].kind}</span></li>`).join('')}</ul>
	</nav>
	${Object.entries(byName).map(([name, calls]) => `
	<section class="docs__hook">
		<h2 id="${name}"><code>${name}</code></h2>
		${calls.map(detail).join('')}
	</section>`).join('')}
</div>`,
		},
	};
}
