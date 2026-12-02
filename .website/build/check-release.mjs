import assert from 'node:assert/strict';
import { spawn } from 'node:child_process';
import { once } from 'node:events';
import { mkdtempSync, readFileSync, readdirSync, rmSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { fileURLToPath } from 'node:url';
import { AxeBuilder } from '@axe-core/playwright';
import { launch } from 'chrome-launcher';
import { HtmlValidate } from 'html-validate';
import lighthouse from 'lighthouse';
import desktopConfig from 'lighthouse/core/config/desktop-config.js';
import { chromium } from 'playwright';

const root = fileURLToPath(new URL('../', import.meta.url));
const dist = new URL('../dist/', import.meta.url);
const files = readdirSync(dist, { recursive: true }).filter((file) => file.endsWith('.html')).sort();
const validator = new HtmlValidate({
	extends: ['html-validate:recommended'],
	rules: {
		'no-trailing-whitespace': 'off', // phpDocumentor emits blank template lines with indentation.
		'valid-id': ['error', { relaxed: true }], // Course anchors start with the module number.
		'no-redundant-role': 'off', // Safari needs role="list" on the unstyled progress indicator.
	},
});
const invalid = [];
const routes = new Map();
for (const file of files) {
	const html = readFileSync(new URL(file, dist), 'utf8');
	const { results } = await validator.validateString(html, file);
	for (const result of results) {
		for (const { ruleId, line, message } of result.messages) invalid.push(`${file}:${line} ${ruleId} ${message}`);
	}
	const route = file === '404.html' ? '/missing-page-for-release-check'
		: '/' + file.replace(/(^|\/)index\.html$/, '$1').replace(/\.html$/, '');
	if (route !== '/contact/') {
		const scripts = new Set(Array.from(html.matchAll(/<script [^>]*src="(\/assets\/js\/[^"]+)"/g), ([, src]) => src));
		const bytes = [...scripts].reduce((total, src) => total + readFileSync(new URL(src.slice(1), dist)).byteLength, 0);
		assert.ok(bytes < 10_000, `${route} ships ${bytes} bytes of first-party JavaScript`);
	}
	routes.set(route, { noindex: /name="robots" content="noindex\b/.test(html), status: file === '404.html' ? 404 : 200 });
}
assert.deepEqual(invalid, [], 'Generated HTML validation failed');
console.log(`HTML valid on ${routes.size} pages.`);

const state = mkdtempSync(`${tmpdir()}/formwright-website-`);
const worker = spawn(process.execPath, [
	'node_modules/wrangler/bin/wrangler.js', 'dev', '--local', '--ip', '127.0.0.1', '--port', '0',
	'--persist-to', state, '--show-interactive-dev-session=false',
], {
	cwd: root,
	env: { ...process.env, WRANGLER_SEND_METRICS: 'false' },
	stdio: ['ignore', 'pipe', 'pipe'],
});
const stopped = once(worker, 'exit');
let log = '';
try {
	const base = await new Promise((resolve, reject) => {
		const timer = setTimeout(() => reject(new Error('Wrangler readiness timed out')), 30_000);
		const record = (buffer) => {
			log = (log + buffer.toString()).slice(-4000);
			const ready = /Ready on (http:\/\/127\.0\.0\.1:\d+)/.exec(log);
			if (ready) {
				clearTimeout(timer);
				resolve(ready[1]);
			}
		};
		worker.stdout.on('data', record);
		worker.stderr.on('data', record);
		worker.once('error', reject);
		stopped.then(() => {
			clearTimeout(timer);
			reject(new Error('Wrangler stopped before it was ready'));
		}, reject);
	});

	for (const [alias, canonical] of [
		['/index.html', '/'],
		['/learn?source=check', '/learn/?source=check'],
		['/learn/index.html', '/learn/'],
		['/docs/classes/Formwright-Merge-Tags.html', '/docs/classes/Formwright-Merge-Tags'],
	]) {
		const response = await fetch(base + alias, { redirect: 'manual' });
		assert.equal(response.status, 301, alias);
		assert.equal(new URL(response.headers.get('location'), base).href, base + canonical);
	}
	const changelog = await fetch(base + '/changelog/');
	assert.ok(changelog.ok);
	assert.match(await changelog.text(), /<h2>\d+\.\d+\.\d+<\/h2>/);

	const browser = await chromium.launch();
	try {
		for (const [width, colorScheme] of [[320, 'light'], [1280, 'dark']]) {
			const context = await browser.newContext({ viewport: { width, height: 900 }, colorScheme });
			const page = await context.newPage();
			// Audit the local site and form markup. The live widget needs its production hostname.
			await page.route('https://challenges.cloudflare.com/**', (request) => request.abort());
			const failures = [];
			for (const [route, { status }] of routes) {
				const response = await page.goto(base + route);
				assert.equal(response?.status(), status, route);
				assert.equal(new URL(page.url()).pathname, route);
				assert.equal(await page.locator('main h1').count(), 1, route);
				if (await page.evaluate(() => document.documentElement.scrollWidth > document.documentElement.clientWidth)) {
					failures.push(`${route} Horizontal overflow`);
				}
				const { violations } = await new AxeBuilder({ page })
					.withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa']).analyze();
				for (const { id, nodes } of violations) failures.push(`${route} ${id} ${nodes.map(({ target }) => target).join(', ')}`);
			}
			assert.deepEqual(failures, [], `Axe or layout checks failed at ${width}px in ${colorScheme} mode`);
			await context.close();
			console.log(`Axe and layout checks passed on ${routes.size} pages at ${width}px in ${colorScheme} mode.`);
		}
	} finally {
		await browser.close();
	}

	const chrome = await launch({
		chromePath: process.env.CHROME_PATH || chromium.executablePath(),
		chromeFlags: ['--headless', '--no-sandbox', '--disable-dev-shm-usage'],
	});
	try {
		// ponytail: budget one route per template rather than every generated page.
		// Add a route when a new layout or third-party integration ships.
		for (const config of [undefined, desktopConfig]) {
			for (const route of [
				'/', '/learn/', '/learn/09-for-developers/entries-rest-api/',
				'/docs/', '/docs/classes/Formwright-Merge-Tags', '/docs/hooks/',
				'/changelog/', '/contact/', '/privacy/', '/contact/thanks/',
			]) {
				const { lhr } = await lighthouse(base + route, {
					port: chrome.port,
					logLevel: 'error',
					blockedUrlPatterns: ['https://challenges.cloudflare.com/*'],
				}, config);
				const scores = Object.fromEntries(Object.entries(lhr.categories).map(([key, { score }]) => [key, score]));
				if (routes.get(route)?.noindex) delete scores.seo;
				console.log(`Lighthouse ${config ? 'desktop' : 'mobile'} ${route} ${JSON.stringify(scores)}`);
				for (const [category, score] of Object.entries(scores)) {
					assert.ok(score >= 0.95, `${route} ${category} scored ${score}; minimum is 0.95`);
				}
			}
		}
	} finally {
		await chrome.kill();
	}
} catch (error) {
	console.error(log);
	throw error;
} finally {
	worker.kill();
	await stopped;
	rmSync(state, { force: true, recursive: true });
}
