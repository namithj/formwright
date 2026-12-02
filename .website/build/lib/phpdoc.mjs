import { execFileSync } from 'node:child_process';
import { createHash, randomUUID } from 'node:crypto';
import { existsSync, mkdirSync, readFileSync, readdirSync, renameSync, rmSync, writeFileSync } from 'node:fs';
import path from 'node:path';
import { escapeHtml } from './template.mjs';

export async function apiReference(root, dist, version) {
	const { phpdocumentor: pin } = JSON.parse(readFileSync(path.join(root, 'package.json'), 'utf8'));
	const cache = path.join(root, '.cache');
	const phar = path.join(cache, `phpDocumentor-${pin.version}.phar`);
	const sha256 = (bytes) => createHash('sha256').update(bytes).digest('hex');
	mkdirSync(cache, { recursive: true });

	if (!existsSync(phar)) {
		const url = `https://github.com/phpDocumentor/phpDocumentor/releases/download/${pin.version}/phpDocumentor.phar`;
		const response = await fetch(url, { signal: AbortSignal.timeout(90_000) });
		if (!response.ok) throw new Error(`phpDocumentor download failed (HTTP ${response.status})`);
		const bytes = Buffer.from(await response.arrayBuffer());
		if (sha256(bytes) !== pin.sha256) throw new Error(`SHA-256 mismatch for ${url}`);
		const temporary = `${phar}.${randomUUID()}.tmp`;
		try {
			writeFileSync(temporary, bytes);
			renameSync(temporary, phar);
		} finally {
			rmSync(temporary, { force: true });
		}
	}
	if (sha256(readFileSync(phar)) !== pin.sha256) {
		throw new Error(`SHA-256 mismatch for ${phar}. Remove the cached file to download a fresh copy.`);
	}

	const docs = path.join(dist, 'docs');
	execFileSync(process.env.PHP ?? 'php', [
		phar, 'run', `--config=${path.join(root, 'phpdoc', 'phpdoc.dist.xml')}`,
		`--target=${docs}`, `--title=Formwright ${version} API`,
		'--no-extensions', '--no-sourcecode', '--no-interaction', '--no-progress',
	], { cwd: root, stdio: 'inherit' });

	// The site layout supplies the chrome and assets. The stock reports and graph are build internals.
	for (const folder of ['css', 'js', 'images', 'reports', 'graphs']) {
		rmSync(path.join(docs, folder), { recursive: true, force: true });
	}

	const pages = [];
	for (const file of readdirSync(docs, { recursive: true, withFileTypes: true })) {
		if (!file.isFile() || !file.name.endsWith('.html')) continue;
		const fullPath = path.join(file.parentPath, file.name);
		const relative = path.relative(docs, fullPath).split(path.sep).join('/');
		const urlPath = relative === 'index.html' ? '/docs/' : `/docs/${relative}`;
		const canonical = urlPath.replace(/\.html$/, '');
		const html = readFileSync(fullPath, 'utf8');
		const generatedTitle = /^<title>([^<]+)<\/title>/.exec(html)?.[1];
		if (!generatedTitle) throw new Error(`phpDocumentor layout missing a title in ${relative}`);
		const title = relative === 'indices/files.html' ? 'Source files' : generatedTitle;
		// ponytail: phpDocumentor's pinned template emits quoted, docs-root-relative URLs.
		// Replace this with an HTML parser if the template starts emitting other forms.
		const body = html.slice(html.indexOf('</title>') + '</title>'.length)
			.replace(`<h1>${generatedTitle}</h1>`, `<h1>${title}</h1>`)
			// ponytail: patch the pinned template output here. Move these repairs into
			// upstream templates if phpDocumentor starts emitting different markup.
			.replace(/(<h2 class="phpdocumentor-content__title">)((?:(?!<\/h2>)[\s\S])*?)(<div class="phpdocumentor-element__package">[\s\S]*?<\/div>)([\s\S]*?<\/h2>)/g, '$1$2$4\n$3')
			.replace(/<aside( class="phpdocumentor-element-found-in">[\s\S]*?)<\/aside>/g, '<div$1</div>')
			.replace(/<\/?(?:head|form)(?:\s[^>]*)?>/g, escapeHtml)
			.replace(/(?<=\w)<(?=(?:string|int|array|mixed)\b)/g, '&lt;')
			.replace(/<dl class="phpdocumentor-table-of-contents">([\s\S]*?)<\/dl>/g, (_, items) => {
				const list = items.replace(/<dt([^>]*)>([\s\S]*?)<\/dt>(?:\s*<dd>([\s\S]*?)<\/dd>)?/g,
					(_, attrs, title, summary) => `<li${attrs}>${title}${summary ? `<div>${summary}</div>` : ''}</li>`);
				return `<ul class="phpdocumentor-table-of-contents">${list}</ul>`;
			})
			.replace(/\b(href|src)=(["'])([^"']*)\2/g, (attr, key, quote, url) => {
				if (/^(?:[\/#]|[\w+.-]+:)/.test(url)) return attr;
				const resolved = new URL(url, 'https://site.invalid/docs/');
				const route = resolved.pathname.replace(/\/index\.html$/, '/').replace(/\.html$/, '');
				return `${key}=${quote}${route}${resolved.search}${resolved.hash}${quote}`;
			});
		const noindex = !(relative === 'index.html' || /^(classes|interfaces|traits|enums)\//.test(relative));
		pages.push({
			file: file.name,
			generated: true,
			body,
			data: {
				title: relative === 'index.html' ? title : `${title} | Formwright API`,
				description: relative === 'index.html' ? `PHP API and WordPress hooks for Formwright ${version}.` : `Formwright PHP reference for ${title}.`,
				path: urlPath,
				canonical_path: canonical,
				noindex,
				styles: 'docs',
			},
		});
	}
	return pages.sort((a, b) => a.data.path.localeCompare(b.data.path));
}
