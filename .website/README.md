# Formwright website (`.website/`)

Source of https://formwrightplugin.com: a static site (plain HTML, CSS and a little JS) served by one Cloudflare Worker with static assets. Only `/api/*` runs Worker code. This folder never ships in the plugin ZIP (`.distignore`, `.gitattributes`). Plan: `.ai/website/plan.md`.

## What is where
- `src/pages/` pages (`.html` or `.md`) with front matter (`title`, `description`, optional `path`, `noindex`, `sitemap`, `styles`, `scripts`, `body_class`).
- `src/learn/course.json` orders the course modules. Within each module, name Markdown lessons `01-lesson-slug.md`, `02-next-lesson.md` and so on. The lesson URL keeps the module directory and drops the filename's number.
- `src/partials/` `layout`, `head`, `header`, `footer`, lesson placeholders. Use `{{> name}}`, `{{var}}`, `{{{raw}}}`, `{{icon:name}}`. Variables include `title`, `description`, `version` and `year`.
- `src/assets/` `css/` (`tokens`, `base`, `components` are bundled into `site.<hash>.css`; `lesson`, `docs` load per page), `js/`, `fonts/` (Roboto Flex, OFL), `icons/` (Material icons, Apache-2.0, inlined at build), `img/`.
- `src/root/` copied to the site root (favicon, apple-touch-icon).
- `build/` the site and hooks generators. `phpdoc/` contains the phpDocumentor configuration and Twig overrides. `worker/` contains the TypeScript Worker.
- `dist/` contains the generated site, including the changelog from the plugin's `readme.txt`.

## Local preview before committing

From the plugin root on your own machine, install the website dependencies once with `npm ci --prefix .website`. With Node 24 and PHP 8.2 or newer, start a preview of your working tree.

```sh
TURNSTILE_SITE_KEY=1x00000000000000000000AA npm --prefix .website run dev -- --local --ip 127.0.0.1 --port 8793
```

Leave the terminal running and open [the local preview](http://127.0.0.1:8793/). Restart the command after editing lessons or page templates so it rebuilds the site. The public test key renders the Contact form for review. The Worker tests cover delivery using mocked services.

### Preview inside DDEV

Run `ddev restart` once from the host terminal in the DDEV project root to apply the preview configuration. On each project start, DDEV builds the working tree and starts the website alongside WordPress. The first start installs missing website dependencies. Open [the DDEV website preview](https://formwright-website.ddev.site/) or find it under **URLs** in `ddev describe`.

After editing site content, rebuild by restarting the website daemon.

```sh
ddev exec supervisorctl restart webextradaemons:website-preview
```

## Commands

Install the plugin's npm dependencies and Chromium from the plugin root before the release check.

```sh
npm ci
npx playwright install --with-deps chromium
```

Run the remaining commands from `.website/`.

```
npm ci            # install (own package.json, separate from the plugin's)
npm run build     # generate site, sitemap, robots, _headers and _redirects
npm run dev       # build, then wrangler dev (static + Worker) on http://localhost:8787
npm run check     # build, links, hook DocBlocks, HTML, axe, routing and Lighthouse
npm run typecheck # tsc --noEmit for the Worker
npm run docs      # build the current PHP API and hooks reference with the site
npm test          # contact Worker tests with mocked provider calls
```
Run `TURNSTILE_SITE_KEY=1x00000000000000000000AA npm run check` to include the contact form markup. The release check starts its own local Worker, runs axe on every HTML route in mobile light and desktop dark mode, and enforces Lighthouse scores of at least 95 on representative routes in both profiles. SEO scoring excludes intentional noindex pages. It checks the site's contact markup locally. Verify the actual Turnstile widget on the production hostname. Set `CHROME_PATH` when using a Chrome executable outside Playwright's default installation.

With the dev server running, use `node build/check-home.mjs` to check the homepage with the plugin's Playwright and axe installs. Pass the dev server URL as the first argument if it uses a different port.

Use `node build/check-course.mjs` to check the Learn index and lessons in Playwright. It accepts the same optional dev server URL.

Use `node build/check-docs.mjs` to check hook scanning and the Docs layouts. It accepts the same optional dev server URL.

Lesson front matter includes `title`, `module` (the module directory), `level`, `minutes`, `since`, and inline JSON arrays for `objectives`, `prerequisites` (earlier lesson URLs) and `docs` (local `/docs/` links). The lesson template generates the objectives, prerequisites, module position, and previous/next navigation. Write the teaching sections as Markdown headings and use `<details><summary>…</summary>…</details>` for the answers. The build checks local file and anchor links.

Building the API and hooks reference needs PHP 8.2+ and a first-run connection to GitHub. The build downloads the pinned phpDocumentor PHAR to `.cache/` and checks its SHA-256 before every run. If the cache file fails verification, remove it and rebuild. The API reference reads the checkout's `includes/` and `formwright.php`. Build from the release tag for production. Missing hook DocBlocks fail `npm run check`. A missing `@since` tag appears as a warning with the source location.

To refresh a lesson screenshot, load the sample data on a disposable WordPress site and follow the lesson to the illustrated step. Run the capture script from the plugin root.

```sh
WP_BASE_URL=http://localhost:8889 node assets/wporg-src/capture-screenshots.js /tmp --lesson entries-list '/wp-admin/admin.php?page=formwright'
```

Add `--pause` to select an editor block, fill a form, or hover over an entry in the browser before resuming the capture. Set `WP_SCREENSHOT_WIDTH` to override 1280 px. Convert the PNG to WebP, put it in `src/assets/img/screenshots/learn/`, and update its width, height and alt text in the lesson to match the new capture.

Version in the footer is read from `../formwright.php` (`Version:`).

## Environment
- `CF_BEACON_TOKEN` is an optional build variable for the Cloudflare Web Analytics beacon.
- `TURNSTILE_SITE_KEY` is the public build variable for the contact form widget. Builds without it display an unavailable message and a support link.
- `ALLOWED_ORIGIN` is a Worker variable. It defaults to `https://formwrightplugin.com`. The Worker checks the browser's origin and the hostname returned by Turnstile.
- `CONTACT_TO` is the Worker variable for the recipient inbox.
- `TURNSTILE_SECRET_KEY` and `RESEND_API_KEY` are Worker secrets. Use the ignored `.dev.vars` for local configuration and Wrangler secrets for deployment.

## Contact verification

`npm test` runs inside Cloudflare's maintained Vitest integration (`@cloudflare/vitest-plugin`). The suite uses the configured local rate-limit binding and Durable Object and mocks the two outbound service calls. The minute limit is five requests per Cloudflare location. The Durable Object caps each IP at 20 attempts per UTC day and expires the counter at the day boundary.

To preview the configured page locally, run `TURNSTILE_SITE_KEY=1x00000000000000000000AA npm run dev`. This public test site key exposes the widget for UI checks. Native submission works with the site’s contact enhancement disabled. The Turnstile widget itself requires JavaScript.

The remote mail test uses `wrangler dev --remote` with an authenticated Cloudflare account, a real Turnstile widget matching the configured origin, a Resend key authorized for `hello@formwrightplugin.com`, and an inbox for `CONTACT_TO`. Build with the widget’s public key before starting the preview. Submit one synthetic message and confirm it arrives in the configured inbox with the submitted address as Reply-To.

## Deploy

The release workflow calls the website workflow after the plugin ZIP is built. It uses the synced release commit. The Website workflow also runs checks on pull requests and can be run manually. Leave `ref` blank to deploy the latest stable tag.

1. Add GitHub secrets `CLOUDFLARE_API_TOKEN` (Workers Scripts Edit for the target account) and `CLOUDFLARE_ACCOUNT_ID`. Create a Turnstile widget for `formwrightplugin.com` and add its public key as the GitHub variable `TURNSTILE_SITE_KEY`. Set `CF_BEACON_TOKEN` if using Cloudflare Web Analytics.
2. Verify the sending domain in Resend with SPF and DKIM, publish a DMARC policy, generate a send-only key and choose the recipient inbox.
3. Push the release tag after the website checks and independent reviews pass. After the first deploy, set the Worker's `CONTACT_TO` variable and the `TURNSTILE_SECRET_KEY` and `RESEND_API_KEY` secrets. Future deploys keep dashboard variables. Attach `formwrightplugin.com`, enable HTTP-to-HTTPS redirection in Cloudflare, and verify the TLS certificate, HSTS, Brotli and canonical redirects on the public host.
4. Submit a synthetic message on the public site and confirm receipt and Reply-To. Confirm that the install, support and Playground links lead to their intended destinations once the WordPress.org listing is published. Check the 404, sitemap, search metadata and analytics settings on the public host. Measure Core Web Vitals with field data when enough traffic is available.

## Security notes
The CSP (`dist/_headers`) forbids inline scripts and styles: write classes, not `style=""`, and put scripts in `src/assets/js/`. The theme bootstrap is the external, render-blocking `theme-init.js`.
