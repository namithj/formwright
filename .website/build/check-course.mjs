import assert from 'node:assert/strict';
import { mkdtempSync, rmSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import path from 'node:path';
import { AxeBuilder } from '@axe-core/playwright';
import { chromium } from 'playwright';
import { checkLinks } from './lib/links.mjs';

const fixture = mkdtempSync(path.join(tmpdir(), 'formwright-links-'));
try {
	writeFileSync(path.join(fixture, 'index.html'), `<h1 id="here">Course</h1>
		<a href="#here">Valid</a><a href="/#missing">Missing anchor</a>
		<img src="missing.webp" alt="Missing image">`);
	assert.deepEqual(checkLinks(fixture), ['index.html: /#missing', 'index.html: missing.webp']);
} finally {
	rmSync(fixture, { recursive: true });
}

const home = new URL(process.argv[2] ?? 'http://localhost:8787/');
const index = new URL('/learn/', home).href;
const browser = await chromium.launch();

try {
	for (const width of [320, 1024, 1280]) {
		for (const colorScheme of ['light', 'dark']) {
			const context = await browser.newContext({ viewport: { width, height: 900 }, colorScheme });
			const page = await context.newPage();
			assert.ok((await page.goto(index)).ok());
			const lessons = await page.locator('.course-module ol').evaluateAll((modules) =>
				modules.map((module) => Array.from(module.querySelectorAll('li > a'), (link) => link.href)));
			assert.deepEqual(lessons.map((module) => module.length), [4, 4, 4, 3, 4, 3, 3, 3, 6]);
			const course = lessons.flat();

			async function checkPage() {
				const fits = await page.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth);
				assert.ok(fits, `Horizontal overflow at ${width}px in ${colorScheme} mode on ${page.url()}`);
				const { violations } = await new AxeBuilder({ page })
					.withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'])
					.analyze();
				assert.deepEqual(violations.map(({ id, nodes }) => [id, ...nodes.map(({ target }) => target)]), [],
					`axe violations at ${width}px in ${colorScheme} mode on ${page.url()}`);
			}

			await checkPage();
			for (const [position, lesson] of course.entries()) {
				assert.ok((await page.goto(lesson)).ok());
				assert.equal(await page.getByRole('navigation', { name: 'Course navigation' }).isVisible(), width >= 1024);
				assert.equal(await page.getByRole('navigation', { name: 'On this page' }).isVisible(), width >= 1280);
				assert.equal(await page.locator('.stepper [aria-current="step"]').count(), 1);
				for (const [rel, expected] of [['prev', course[position - 1]], ['next', course[position + 1]]]) {
					const links = await page.locator(`.lesson-pagination a[rel="${rel}"]`).evaluateAll((items) => items.map((link) => link.href));
					assert.deepEqual(links, expected ? [expected] : []);
				}
				const answers = page.locator('.lesson__body details');
				const length = await answers.count();
				assert.ok(length >= 2 && length <= 3, `Expected two or three answers on ${lesson}`);
				await answers.first().locator('summary').click();
				assert.equal(await answers.first().evaluate((details) => details.open), true);
				for (const image of await page.locator('.lesson__body img').all()) {
					await image.scrollIntoViewIfNeeded();
					await image.evaluate((element) => element.decode());
				}
				await checkPage();
			}
			await context.close();
			console.log(`Course and ${course.length} lessons passed at ${width}px in ${colorScheme} mode.`);
		}
	}
	const withoutScripts = await browser.newPage({ viewport: { width: 320, height: 900 }, javaScriptEnabled: false });
	await withoutScripts.goto(index);
	await withoutScripts.locator('.course-module li > a').first().click();
	await withoutScripts.locator('.lesson__body summary').first().click();
	assert.equal(await withoutScripts.locator('.lesson__body details[open]').count(), 1);
	const nextLesson = withoutScripts.locator('.lesson-pagination a[rel="next"]');
	const nextPath = await nextLesson.getAttribute('href');
	await nextLesson.click();
	assert.equal(new URL(withoutScripts.url()).pathname, nextPath);
} finally {
	await browser.close();
}
