---
title: Without JavaScript
module: 07-caching-no-js-and-performance
level: Advanced
minutes: 10
objectives: ["Test an ordinary form submission with JavaScript disabled.", "Identify the cache rules needed for the native confirmation or errors."]
prerequisites: ["/learn/07-caching-no-js-and-performance/forms-on-cached-pages/"]
docs: ["/docs/classes/Formwright-Nojs-Handler#method_maybe_handle", "/docs/classes/Formwright-Submission#method_handle"]
since: 1.0.0
---

## Why it matters

When JavaScript is unavailable, a Formwright form can send an ordinary form POST. The browser loads a new page to display a confirmation or, when WordPress finds a field error, a form the visitor can correct.

## Step by step

1. In a separate browser profile or developer tools tab, disable JavaScript and load your published practice form signed out. Use a form set to **Show the confirmation message** so you can check the result on the same page.
2. Try to submit with a required field empty. Your browser may stop the submission and point to that field. Fill in the form with practice data, take a few seconds to review it, then submit.
3. Look for the confirmation and `fw_result` in the URL. WordPress redirects the browser to this temporary result. It can be read once and expires after ten minutes. Reloading the result can bring back the plain form. A form with a redirect confirmation goes to the configured destination.
4. Find the entry in **Forms → Entries**. If the entry exists but the confirmation was missing on the first visit, check that your cache forwards form POSTs to WordPress and bypasses its page cache for requests containing `fw_result`. A cache that ignores the query string can deliver the regular page in place of the result.
5. If an old cached form displays **Please submit again.**, review the values and submit again. Formwright can return the values with a fresh token. Make sure a cache serves form pages for less than seven days, or refresh their content before the tokens expire.

<figure>
  <img src="/assets/img/screenshots/learn/runtime-native-result.webp" width="700" height="796" loading="lazy" alt="A form rendered after an expired token displays Please submit again above the fields with the practice name and email still filled in.">
  <figcaption>After an expired token, review the values and submit the refreshed form.</figcaption>
</figure>

## Try it yourself

Which response actually displays the confirmation? In the browser’s **Network** panel, turn on **Preserve log**, then make a fresh test submission with JavaScript disabled. Find the POST and the GET for `fw_result`, and compare the GET with a normal visit to the page.

## Check your understanding

<details>
  <summary>Why might a refresh show the form again after a successful submission?</summary>
  <p>The result was read when WordPress served the confirmation. The entry can still be in the dashboard.</p>
</details>

<details>
  <summary>How can a cache hide a confirmation even after WordPress saves the entry?</summary>
  <p>The cache can serve the regular page for the result URL. Bypass that cache when the request contains <code>fw_result</code>.</p>
</details>

## Going further

[Compare the assets a form page and a regular page load](/learn/07-caching-no-js-and-performance/what-loads-and-when/).
