---
title: What loads and when
module: 07-caching-no-js-and-performance
level: Advanced
minutes: 8
objectives: ["Compare Formwright assets on two published pages.", "Test the effect of turning off the supplied form styles."]
prerequisites: ["/learn/07-caching-no-js-and-performance/without-javascript/"]
docs: ["/docs/classes/Formwright-Assets#method_prescan", "/docs/classes/Formwright-Assets#method_styles_enabled"]
since: 1.0.0
---

## Why it matters

WordPress loads Formwright’s public stylesheet and submission script where a form renders. Pages can load those assets when they show a form from a shared footer, template part or widget area. Formwright also checks active block widgets to load the stylesheet early, so the stylesheet can appear on a page whose layout omits that widget.

## Step by step

1. Open a page with a published form and a second page with no form anywhere in its layout. For a clean comparison, use a practice site with no Form blocks in its active widgets. Open the browser’s **Network** panel, disable its cache and reload each page with the panel open.
2. Filter the requests by `formwright`. On the form page, look for `build/view/index.js` and the stylesheet `build/style/form.css` or `build/style/form-rtl.css` for a right-to-left language. On the page without a form, those Formwright files should be absent. An asset optimiser can combine or rename files. For a direct comparison, use a practice site with optimisation off.
3. On the practice site, open **Forms → Settings → General**. Clear **Load the form styles** and choose **Save Changes**. Reload the form page and look for the stylesheet again. The stylesheet is removed from the public page while the view script can still load.
4. With the stylesheet off, test the published form. Check the field spacing, visible keyboard focus and error text under your theme. Re-enable **Load the form styles** after the test unless your theme supplies the form styling.

<figure>
  <img src="/assets/img/screenshots/learn/runtime-load-styles.webp" width="848" height="569" loading="lazy" alt="General settings shows the Load the form styles checkbox and its help text about using the theme’s styles.">
  <figcaption>The setting controls Formwright’s stylesheet on public pages.</figcaption>
</figure>

## Try it yourself

Choose a page without a Form block in its own content. Check the published footer and other shared areas for a form, then compare what you see with the requests in the **Network** panel.

## Check your understanding

<details>
  <summary>Why can the stylesheet load on a page with no form in its content?</summary>
  <p>A shared part of the layout can render a form, or an active block widget can cause WordPress to load the stylesheet early.</p>
</details>

<details>
  <summary>Which setting lets your theme supply the public form styling?</summary>
  <p>Clear <strong>Load the form styles</strong> in <strong>Forms → Settings → General</strong>.</p>
</details>

## Going further

[Find other places a form can render](/learn/03-confirmation-and-layout/forms-in-site-layouts/) and [test the published form with a keyboard](/learn/08-privacy-and-accessibility/accessible-forms/).
