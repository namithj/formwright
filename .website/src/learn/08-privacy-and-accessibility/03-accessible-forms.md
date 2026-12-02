---
title: Build and test an accessible form
module: 08-privacy-and-accessibility
level: Advanced
minutes: 12
objectives: ["Explain what WCAG 2.2 Level AA applies to on a page with a form.", "Check a form’s keyboard order, error recovery and confirmation on the published page."]
prerequisites: ["/learn/02-fields/field-settings/", "/learn/03-confirmation-and-layout/submit-and-confirmation/"]
docs: ["/docs/classes/Formwright-Field-Renderer#method_render", "/docs/classes/Formwright-Form-Renderer#method_render", "/docs/classes/Formwright-Confirmation-Renderer#method_render"]
since: 1.0.0
---

## Why it matters

WCAG 2.2 Level AA covers the full page and any steps the visitor has to complete. Formwright provides labels wired to their fields, labelled groups of choices, links from the error summary to the fields, and a status region for the confirmation. Your labels, instructions, theme and page layout also affect how easily visitors can complete the form.

## Step by step

1. In your practice form, give each visible field a clear **Label**. Put format instructions in **Help text**, where visitors can still read them while typing. For grouped choices, give the group a label that explains the decision.
2. On the published form, use **Tab** and **Shift+Tab** to move through the fields and the submit button. Check that the order makes sense and each focused control is easy to see. On a narrow viewport or at higher zoom, make sure you can read the labels and reach every control.
3. With JavaScript available and **Send without reloading the page** enabled, enter an invalid email or leave a required field empty. Activate the submit button with the keyboard and check that focus moves to the error summary. Activate a summary link and verify that focus moves to the field that needs attention.
4. Fix the errors and try again. When the form uses an inline confirmation, check that focus moves to the confirmation. Try the same journey with a screen reader and listen for field labels, errors and the confirmation. If the form redirects, check the destination page as part of the same journey.

<figure>
  <img src="/assets/img/screenshots/learn/privacy-accessible-errors.webp" width="685" height="480" loading="lazy" alt="The published contact form shows a focused error summary with links to the fields that need correction.">
  <figcaption>Use the summary links to return to the fields that need attention.</figcaption>
</figure>

## Try it yourself

Change one label or help message, then repeat the test without touching the mouse. Ask another person to do the same using a sample submission and compare where each of you paused or needed clarification.

## Check your understanding

<details>
  <summary>Which parts of the published page affect WCAG 2.2 Level AA conformance?</summary>
  <p>The entire page matters, including your labels and instructions, theme styles and other elements visitors encounter. A redirect destination is also part of the journey if visitors need it to complete the task.</p>
</details>

<details>
  <summary>What should happen when you activate an error summary link with the keyboard?</summary>
  <p>The browser should take you to the field the message identifies, so you can correct it.</p>
</details>

## Going further

Read the [W3C explanation of WCAG 2.2 conformance](https://www.w3.org/WAI/WCAG22/Understanding/conformance) and [test the form with JavaScript disabled](/learn/07-caching-no-js-and-performance/without-javascript/).
