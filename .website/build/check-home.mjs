import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { AxeBuilder } from '@axe-core/playwright';
import { chromium } from 'playwright';

const home = new URL(process.argv[2] ?? 'http://localhost:8787/');
const blueprint = JSON.parse(readFileSync(new URL('../../assets/blueprints/blueprint.json', import.meta.url), 'utf8'));
const browser = await chromium.launch();

try {
	for (const width of [320, 390, 1280]) {
		for (const colorScheme of ['light', 'dark']) {
			const context = await browser.newContext({ viewport: { width, height: 900 }, colorScheme });
			const page = await context.newPage();
			assert.ok((await page.goto(home.href)).ok());
			for (const image of await page.locator('main img').all()) {
				await image.scrollIntoViewIfNeeded();
				await image.evaluate((element) => element.decode());
				if (width === 320) assert.match(await image.evaluate((element) => element.currentSrc), /-480\.webp$/);
			}
			const fits = await page.evaluate(() => {
				const { scrollWidth, clientWidth } = document.documentElement;
				return scrollWidth <= clientWidth;
			});
			assert.ok(fits, `Horizontal overflow at ${width}px in ${colorScheme} mode`);
			const { violations } = await new AxeBuilder({ page })
				.withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'])
				.analyze();
			const failures = violations.map(({ id, nodes }) => [id, ...nodes.map(({ target }) => target)]);
			assert.deepEqual(failures, [], `axe violations at ${width}px in ${colorScheme} mode`);
			if (width === 320) {
				const opener = page.getByRole('button', { name: 'Open menu' });
				await opener.click();
				assert.ok(await page.getByRole('dialog', { name: 'Menu' }).isVisible());
				const cdp = await context.newCDPSession(page);
				const { nodes } = await cdp.send('Accessibility.getFullAXTree');
				assert.ok(!nodes.some((node) => !node.ignored && node.role?.value === 'main'));
				await cdp.detach();
				assert.ok(await page.getByRole('button', { name: 'Close menu' }).evaluate((button) => button === document.activeElement));
				await page.keyboard.press('Escape');
				await page.waitForFunction(() => document.activeElement?.getAttribute('aria-expanded') === 'false');
				await opener.click();
				await page.mouse.click(300, 10);
				await page.waitForFunction(() => document.activeElement?.getAttribute('aria-expanded') === 'false');
				await opener.click();
				await page.setViewportSize({ width: 1280, height: 900 });
				await page.waitForFunction(() => document.activeElement?.matches('.app-bar__brand'));
			}
			await context.close();
		}
	}

	const page = await browser.newPage({ viewport: { width: 320, height: 900 }, javaScriptEnabled: false });
	await page.goto(home.href);
	assert.ok(await page.getByRole('navigation', { name: 'Main', exact: true }).isVisible());
	const demo = new URL(await page.getByRole('link', { name: 'Try in WordPress Playground' }).getAttribute('href'));
	assert.equal(demo.origin, 'https://playground.wordpress.net');
	assert.deepEqual(JSON.parse(Buffer.from(demo.hash.slice(1), 'base64').toString()), blueprint);
	const install = page.locator('main').getByRole('link', { name: 'Get the plugin' });
	assert.deepEqual(await install.evaluateAll((links) => links.map((link) => link.href)), [
		'https://wordpress.org/plugins/formwright/',
		'https://wordpress.org/plugins/formwright/',
	]);

	const canonical = new URL(await page.locator('link[rel="canonical"]').getAttribute('href'));
	const socialImage = new URL(await page.locator('meta[property="og:image"]').getAttribute('content'));
	assert.equal(socialImage.origin, canonical.origin);
	const image = await page.request.get(new URL(socialImage.pathname, home).href);
	assert.ok(image.ok());
	assert.match(image.headers()['content-type'], /^image\//);

	const robots = await page.request.get(new URL('/robots.txt', home).href);
	const sitemap = await page.request.get(new URL('/sitemap.xml', home).href);
	assert.ok(robots.ok() && sitemap.ok());
	assert.ok((await robots.text()).includes(`Sitemap: ${canonical.origin}/sitemap.xml`));
	assert.ok((await sitemap.text()).includes(`<loc>${canonical.href}</loc>`));
	console.log('Home checks passed in light and dark themes at 320, 390, and 1280px.');
} finally {
	await browser.close();
}
