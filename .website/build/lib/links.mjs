import { readFileSync, readdirSync, statSync } from 'node:fs';
import path from 'node:path';

function walk(dir, files = []) {
	for (const name of readdirSync(dir)) {
		const p = path.join(dir, name);
		statSync(p).isDirectory() ? walk(p, files) : files.push(p);
	}
	return files;
}

function resolveFile(distDir, pathname) {
	const target = path.resolve(distDir, `.${decodeURIComponent(pathname)}`);
	if (target !== distDir && !target.startsWith(distDir + path.sep)) return;
	const index = path.join(target, 'index.html');
	const candidates = pathname.endsWith('/') ? [index] : [target, index, `${target}.html`];
	return candidates.find((file) => statSync(file, { throwIfNoEntry: false })?.isFile());
}

// Check local files and HTML anchors. External URLs are outside the build.
export function checkLinks(distDir) {
	const origin = 'https://site.invalid';
	const broken = [];
	const pages = walk(distDir).filter((file) => file.endsWith('.html')).map((file) => [file, readFileSync(file, 'utf8')]);
	const anchors = new Map(pages.map(([file, html]) => [file,
		new Set(Array.from(html.matchAll(/\s(?:id|name)=["']([^"']+)["']/g), (match) => match[1])),
	]));
	for (const [file, html] of pages) {
		const relative = path.relative(distDir, file).split(path.sep).join('/');
		const base = `${origin}/${relative.replace(/(^|\/)index\.html$/, '$1')}`;
		for (const [, href] of html.matchAll(/\s(?:href|src)=["']([^"']+)["']/g)) {
			const url = new URL(href, base);
			if (url.origin !== origin) continue;
			const target = resolveFile(distDir, url.pathname);
			const anchor = decodeURIComponent(url.hash.slice(1));
			if (!target || (anchor && anchors.has(target) && !anchors.get(target).has(anchor))) {
				broken.push(`${relative}: ${href}`);
			}
		}
	}
	return broken;
}
