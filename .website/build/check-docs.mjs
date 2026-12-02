import assert from 'node:assert/strict';
import { mkdtempSync, mkdirSync, rmSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import path from 'node:path';
import { AxeBuilder } from '@axe-core/playwright';
import { chromium } from 'playwright';
import { hookReference } from './hooks.mjs';

const fixture = mkdtempSync(path.join(tmpdir(), 'formwright-hooks-'));
try {
	mkdirSync(path.join(fixture, 'includes'));
	writeFileSync(path.join(fixture, 'formwright.php'), "<?php\ndo_action('formwright_missing');\n");
	writeFileSync(path.join(fixture, 'includes', 'test.php'), `<?php
/** Filter a map.
 * @since 1.0.0
 * @param array<string, mixed> $map The map.
 */
$map = \\apply_filters(
    'formwright_example',
    $map
);
$fake = "do_action('formwright_in_string')";
$object->do_action('formwright_in_method');
`);
	const result = hookReference(fixture, '1.0.0');
	assert.deepEqual(result.missing, ['formwright.php:2 formwright_missing']);
	assert.deepEqual(result.missingSince, []);
	assert.match(result.page.body, /id="formwright_example"/);
	assert.match(result.page.body, /array&lt;string, mixed&gt;/);
	assert.match(result.page.body, /includes\/test\.php#L6/);
	assert.doesNotMatch(result.page.body, /formwright_in_string|formwright_in_method/);
} finally {
	rmSync(fixture, { recursive: true });
}

const base = new URL(process.argv[2] ?? 'http://localhost:8787/');
const pages = ['/docs/', '/docs/hooks/', '/docs/classes/Formwright-Merge-Tags', '/docs/files/includes-class-validator', '/docs/indices/files'];
const browser = await chromium.launch();
try {
	for (const width of [320, 1280]) {
		for (const colorScheme of ['light', 'dark']) {
			const context = await browser.newContext({ viewport: { width, height: 900 }, colorScheme });
			const page = await context.newPage();
			for (const route of pages) {
				assert.ok((await page.goto(new URL(route, base).href)).ok(), route);
				assert.equal(await page.locator('main h1').count(), 1, route);
				if (route === '/docs/indices/files') assert.equal(await page.locator('main h1').textContent(), 'Source files');
				assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth), route);
				const { violations } = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21aa', 'wcag22aa']).analyze();
				assert.deepEqual(violations.map(({ id }) => id), [], `${route} ${width}px ${colorScheme}`);
			}
			await context.close();
		}
	}
	console.log('Hook scanner and documentation browser checks passed.');
} finally {
	await browser.close();
}
