import { createHash } from 'node:crypto';
import { cpSync, mkdirSync, readFileSync, readdirSync, writeFileSync, statSync } from 'node:fs';
import path from 'node:path';

const hash = (buf) => createHash('sha256').update(buf).digest('hex').slice(0, 8);

// CSS bundle served as /assets/css/site.css = tokens + base + components.
const SITE_CSS = ['tokens.css', 'base.css', 'components.css'];

// Copies assets to dist/assets. CSS and JS get content-hashed names.
// Returns a map of logical URL -> hashed URL, e.g. /assets/css/site.css -> /assets/css/site.3f2a1c9d.css
export function buildAssets(srcDir, distDir) {
	const map = {};
	const out = path.join(distDir, 'assets');
	mkdirSync(out, { recursive: true });

	const emit = (sub, name, buf) => {
		const ext = path.extname(name);
		const hashed = `${path.basename(name, ext)}.${hash(buf)}${ext}`;
		mkdirSync(path.join(out, sub), { recursive: true });
		writeFileSync(path.join(out, sub, hashed), buf);
		map[`/assets/${sub}/${name}`] = `/assets/${sub}/${hashed}`;
	};

	const cssDir = path.join(srcDir, 'css');
	const read = (f) => readFileSync(path.join(cssDir, f), 'utf8');
	emit('css', 'site.css', Buffer.from(SITE_CSS.map(read).join('\n')));
	for (const f of readdirSync(cssDir)) if (!SITE_CSS.includes(f) && f.endsWith('.css')) emit('css', f, readFileSync(path.join(cssDir, f)));

	const jsDir = path.join(srcDir, 'js');
	for (const f of readdirSync(jsDir)) if (f.endsWith('.js')) emit('js', f, readFileSync(path.join(jsDir, f)));

	// Unhashed: fonts and images. Icons are inlined into pages, not served.
	for (const sub of ['fonts', 'img']) {
		const from = path.join(srcDir, sub);
		if (statSync(from, { throwIfNoEntry: false })) cpSync(from, path.join(out, sub), { recursive: true });
	}
	return map;
}

export function rewriteAssetUrls(html, map) {
	return html.replace(/\/assets\/(?:css|js)\/[\w.-]+\.(?:css|js)/g, (u) => map[u] ?? u);
}
