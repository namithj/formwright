---
title: Forms on cached pages
module: 07-caching-no-js-and-performance
level: Advanced
minutes: 10
objectives: ["Explain how the seven-day render token affects cached forms.", "Verify that a cached form still saves an entry for a signed-out visitor."]
prerequisites: ["/learn/01-foundations/publish-and-test/"]
docs: ["/docs/classes/Formwright-Render-Token#method_verify", "/docs/classes/Formwright-Rest-Token#method_handle"]
since: 1.0.0
---

## Why it matters

A page cache can serve the same form HTML to many visitors. That HTML includes a signed render token that helps WordPress verify the form and its field settings. Formwright accepts the token for seven days. When the form submits in the background, it can ask WordPress for a new token and keep the visitor’s answers.

## Step by step

1. Leave **Send without reloading the page** enabled in your practice form’s **Form** block settings. Visit the published page signed out. If you use a cache, load the page twice and check the second response in the browser’s **Network** panel for the cache-hit indicator your host provides.
2. Submit a practice message and look for the expected confirmation. In **Forms → Entries**, look for the new entry and compare its values with what you sent.
3. Open the **Network** panel during a later test. On a page with an old token, look for a request whose URL contains `formwright/v1/token`. The browser can refresh a token older than 12 hours before sending. If WordPress reports that a token has expired, the browser can refresh it and retry the submission once.
4. Forward token and submit requests to WordPress and keep token responses out of the cache. After editing the form, purge any cached page that shows it so visitors get the current fields.

<figure>
  <img src="/assets/img/screenshots/learn/runtime-cache-entry.webp" width="1078" height="324" loading="lazy" alt="The Entries screen lists a practice submission called Cached Page Check.">
  <figcaption>Use the saved entry to verify a test from the cached page.</figcaption>
</figure>

## Try it yourself

If you have a cache on your practice site, change the form’s submit button text, purge the page and visit it signed out. Confirm that the updated button appears, then send a message with a distinctive sample name and look for its entry.

## Check your understanding

<details>
  <summary>Can a routine submission from a fresh page work without a token request?</summary>
  <p>Yes. The rendered page already carries a current token.</p>
</details>

<details>
  <summary>Why purge a cached page after changing the form?</summary>
  <p>The page can still show the previous field list. Purging it lets visitors load the updated form.</p>
</details>

## Going further

[Test the fallback for a form that reloads](/learn/07-caching-no-js-and-performance/without-javascript/).
