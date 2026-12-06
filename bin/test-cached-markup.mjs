/**
 * S15 browser check. Run after bin/test-upgrade-path.sh and npm run build.
 */
/* eslint-disable no-console */
import assert from 'node:assert/strict';
import { readdir, readFile } from 'node:fs/promises';
import path from 'node:path';
import { chromium } from '@playwright/test';

const cache = 'tests/user-configs/snapshots/_previous';
const fixtures = ( await readdir( cache ) ).filter( ( file ) =>
	/^(0[1-9]|1[0-9]|20)-.*\.json$/.test( file )
);
assert.equal(
	fixtures.length,
	20,
	'Capture all 20 configurations before running S15 in the browser.'
);

const core = process.env.WP_TESTS_ABSPATH || '.cache/wp-core/latest';
const interactivity = await readFile(
	path.join(
		core,
		'wp-includes/js/dist/script-modules/interactivity/index.min.js'
	),
	'utf8'
);
const view = await readFile( 'build/view/index.js', 'utf8' );
const origin = 'http://formwright.test';
const browser = await chromium.launch();

try {
	for ( const fixture of fixtures ) {
		const { html } = JSON.parse(
			await readFile( path.join( cache, fixture ), 'utf8' )
		);
		const page = await browser.newPage();
		const errors = [];
		page.on( 'pageerror', ( error ) => errors.push( error.message ) );
		await page.route( '**/*', ( route ) => {
			const url = new URL( route.request().url() );
			if ( url.origin !== origin ) {
				return route.abort();
			}
			switch ( url.pathname ) {
				case '/interactivity.js':
					return route.fulfill( {
						contentType: 'text/javascript',
						body: interactivity,
					} );
				case '/view.js':
					return route.fulfill( {
						contentType: 'text/javascript',
						body: view,
					} );
				case '/':
					return route.fulfill( {
						contentType: 'text/html',
						body: `<!doctype html><meta charset="UTF-8">
							<script type="importmap">{"imports":{"@wordpress/interactivity":"/interactivity.js"}}</script>
							<main>${ html[ url.searchParams.get( 'location' ) ] }</main>
							<script type="module" src="/view.js"></script>`,
					} );
				default:
					return route.abort();
			}
		} );

		for ( const location of Object.keys( html ) ) {
			await page.goto(
				origin + '/?location=' + encodeURIComponent( location )
			);
			const forms = page.locator( 'form.formwright-form[data-wp-init]' );
			const count = await forms.count();
			if ( count ) {
				await page.waitForFunction(
					( expected ) =>
						document.querySelectorAll(
							'form.formwright-form[data-wp-init][novalidate]'
						).length === expected,
					count
				);
			}
		}
		assert.deepEqual( errors, [], fixture );
		await page.close();
		console.log( fixture + ' cached HTML loaded' );
	}
} finally {
	await browser.close();
}
