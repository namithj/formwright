// Static site generator: src/pages + partials -> dist/. Run: node build/build.mjs
import { cpSync, existsSync, mkdirSync, readFileSync, readdirSync, rmSync, writeFileSync } from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import MarkdownIt from 'markdown-it';
import { parseFrontMatter } from './lib/frontmatter.mjs';
import { createRenderer, escapeHtml } from './lib/template.mjs';
import { buildAssets, rewriteAssetUrls } from './lib/assets.mjs';
import { checkLinks } from './lib/links.mjs';
import { courseIndex, lessonTemplateVars, loadCourse } from './lib/course.mjs';
import { apiReference } from './lib/phpdoc.mjs';
import { hookReference } from './hooks.mjs';

const ROOT = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const SRC = path.join(ROOT, 'src');
const DIST = path.join(ROOT, 'dist');
const ORIGIN = 'https://formwrightplugin.com';
const SECTIONS = ['learn', 'docs', 'changelog', 'contact'];

const pluginHeader = readFileSync(path.join(ROOT, '..', 'formwright.php'), 'utf8');
const version = /^\s*\*?\s*Version:\s*(\S+)/m.exec(pluginHeader)?.[1];
if (!version) throw new Error('Could not read Version: from ../formwright.php');
const year = String(new Date().getFullYear());
const beaconToken = process.env.CF_BEACON_TOKEN?.trim();
const turnstileSiteKey = process.env.TURNSTILE_SITE_KEY?.trim();
if (turnstileSiteKey && !/^[a-z0-9_-]+$/i.test(turnstileSiteKey)) throw new Error('Invalid TURNSTILE_SITE_KEY');
const demoBlueprint = JSON.parse(readFileSync(path.join(ROOT, '..', 'assets', 'blueprints', 'blueprint.json'), 'utf8'));
const playgroundUrl = `https://playground.wordpress.net/#${Buffer.from(JSON.stringify(demoBlueprint)).toString('base64')}`;
const course = loadCourse(path.join(SRC, 'learn'), version);
const hooks = hookReference(path.dirname(ROOT), version);
if (hooks.missing.length) console.warn(`Hooks missing DocBlocks:\n  ${hooks.missing.join('\n  ')}`);
if (hooks.missingSince.length) console.warn(`Hook DocBlocks missing @since:\n  ${hooks.missingSince.join('\n  ')}`);

rmSync(DIST, { recursive: true, force: true });
mkdirSync(DIST, { recursive: true });

const assetMap = buildAssets(path.join(SRC, 'assets'), DIST);
if (existsSync(path.join(SRC, 'root'))) cpSync(path.join(SRC, 'root'), DIST, { recursive: true });

const { render } = createRenderer({
	partialsDir: path.join(SRC, 'partials'),
	iconsDir: path.join(SRC, 'assets', 'icons'),
});
const md = new MarkdownIt({ html: true, linkify: true, typographer: true });
const changelog = readFileSync(path.join(ROOT, '..', 'readme.txt'), 'utf8')
	.split(/^== Changelog ==\s*$/m)[1]?.split(/^== .+ ==\s*$/m)[0].trim();
if (!changelog) throw new Error('Could not read the changelog from ../readme.txt');

const pagesDir = path.join(SRC, 'pages');
const sitemap = [];
const redirects = [];
const pages = readdirSync(pagesDir).sort().filter((file) => ['.html', '.md'].includes(path.extname(file)))
	.map((file) => ({ file, ...parseFrontMatter(readFileSync(path.join(pagesDir, file), 'utf8')) }));
for (const lesson of course.lessons) pages.push({ file: lesson.name, data: lesson.data, body: lesson.body, lesson });
pages.push(...await apiReference(ROOT, DIST, version), hooks.page);

for (const { file, data, body, lesson, generated } of pages) {
	const ext = path.extname(file);
	const name = path.basename(file, ext);
	if (!data.title) throw new Error(`${file}: front matter needs a title`);

	const urlPath = data.path ?? (name === 'index' ? '/' : name === '404' ? '/404.html' : `/${name}/`);
	const canonicalPath = data.canonical_path ?? urlPath;
	const outFile =
		urlPath === '/' ? 'index.html' : urlPath.endsWith('/') ? path.join(urlPath.slice(1), 'index.html') : urlPath.slice(1);
	const isNotFound = urlPath === '/404.html';
	const canonical = ORIGIN + canonicalPath;

	const vars = {
		title: data.title,
		description: data.description ?? lesson?.data.objectives[0] ?? 'Build forms in the WordPress block editor. Entries, email and spam protection included.',
		canonical_link: isNotFound ? '' : `<link rel="canonical" href="${escapeHtml(canonical)}">`,
		social_url: isNotFound ? '' : `<meta property="og:url" content="${escapeHtml(canonical)}">`,
		origin: ORIGIN,
		playground_url: playgroundUrl,
		path: urlPath,
		version,
		year,
		robots: data.noindex ? 'noindex, follow' : 'index, follow',
		body_class: data.body_class ?? '',
		extra_css: (data.styles ? String(data.styles).split(/\s+/) : [])
			.map((s) => `<link rel="stylesheet" href="/assets/css/${s}.css">`)
			.join('\n\t'),
		extra_js: (data.scripts ? String(data.scripts).split(/\s+/) : [])
			.map((s) => `<script defer src="/assets/js/${s}.js"></script>`)
			.join('\n'),
	};
	for (const s of SECTIONS) {
		const sectionPath = `/${s}/`;
		vars[`current_${s}`] = urlPath === sectionPath ? ' aria-current="page"'
			: urlPath.startsWith(sectionPath) ? ' aria-current="location"' : '';
	}
	if (urlPath === '/learn/') vars.course_modules = courseIndex(course);
	if (urlPath === '/changelog/') vars.changelog = md.render(changelog.replace(/^= (.+) =$/gm, '## $1'));
	if (urlPath === '/contact/') {
		vars.contact_form = turnstileSiteKey
			? render('{{> contact-form}}', { turnstile_site_key: turnstileSiteKey })
			: '<p>The contact form is temporarily unavailable.</p>';
	}

	let content = generated ? body : render(body, vars);
	if (lesson) content = render('{{> lesson}}', { ...vars, ...lessonTemplateVars(course, lesson, content, md) });
	else if (ext === '.md') content = md.render(content);
	let html = render('{{> layout}}', { ...vars, content });

	if (beaconToken) {
		const tag = `<script defer src="https://static.cloudflareinsights.com/beacon.min.js" data-cf-beacon="${escapeHtml(JSON.stringify({ token: beaconToken }))}"></script>`;
		html = html.replace('</body>', `${tag}\n</body>`);
	}
	html = rewriteAssetUrls(html, assetMap);

	const dest = path.join(DIST, outFile);
	mkdirSync(path.dirname(dest), { recursive: true });
	writeFileSync(dest, html);
	if (isNotFound) continue;
	if (!data.noindex && data.sitemap !== false) sitemap.push(canonicalPath);
	for (const alias of new Set([`/${outFile}`, canonicalPath === '/' ? '/' : canonicalPath.endsWith('/') ? canonicalPath.slice(0, -1) : canonicalPath + '/'])) {
		if (alias !== canonicalPath) redirects.push(`${alias} ${canonicalPath} 301`);
	}
}

const urls = sitemap.map((p) => `\t<url><loc>${ORIGIN}${p}</loc></url>`).join('\n');
writeFileSync(
	path.join(DIST, 'sitemap.xml'),
	`<?xml version="1.0" encoding="UTF-8"?>\n<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">\n${urls}\n</urlset>\n`
);
writeFileSync(path.join(DIST, 'robots.txt'), `User-agent: *\nAllow: /\n\nSitemap: ${ORIGIN}/sitemap.xml\n`);
writeFileSync(path.join(DIST, '_redirects'), redirects.join('\n') + '\n');

// Security headers (Workers static assets read dist/_headers). The CSP has no inline script or style:
// the theme bootstrap is an external, hashed file loaded before first paint.
const csp = [
	"default-src 'self'",
	"script-src 'self' https://challenges.cloudflare.com https://static.cloudflareinsights.com",
	"style-src 'self'",
	"font-src 'self'",
	"img-src 'self' data:",
	"connect-src 'self' https://cloudflareinsights.com",
	"frame-src https://challenges.cloudflare.com",
	"object-src 'none'",
	"base-uri 'self'",
	"form-action 'self'",
	"frame-ancestors 'none'",
].join('; ');
writeFileSync(
	path.join(DIST, '_headers'),
	`/*
  Content-Security-Policy: ${csp}
  X-Content-Type-Options: nosniff
  Referrer-Policy: strict-origin-when-cross-origin
  Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=(), usb=(), interest-cohort=()

https://formwrightplugin.com/*
  Strict-Transport-Security: max-age=31536000

/assets/css/*
  Cache-Control: public, max-age=31536000, immutable

/assets/js/*
  Cache-Control: public, max-age=31536000, immutable

/assets/fonts/*
  Cache-Control: public, max-age=2592000
`
);

const broken = checkLinks(DIST);
if (broken.length) {
	console.error(`\nBroken internal links (${broken.length}):\n  ${broken.join('\n  ')}`);
	process.exit(1);
}
if (process.argv.includes('--check') && hooks.missing.length) process.exit(1);
console.log(`Built ${sitemap.length} indexable pages, Formwright ${version}, beacon ${beaconToken ? 'on' : 'off'}. Links OK.`);
