---
title: Reuse a form from the Forms library
module: 03-confirmation-and-layout
level: Beginner
minutes: 8
objectives: ["Publish one library form.", "Place the same form on several pages with Form Reference."]
prerequisites: ["/learn/01-foundations/publish-and-test/"]
docs: ["/docs/classes/Formwright-Form-Library"]
since: 1.1.0
---

Use a practice site running Formwright 1.1.0 or later. In the [Playground demo](/), you can also inspect **Workshop enquiries**, which appears on the **Workshop contact** and **Workshop support** pages.

## Step by step

1. Open **Forms → Add form** on the practice site. Name the form **Library Contact**, leave the starter fields, and select **Publish**.
2. Create a page named **Contact us**. Add a **Form Reference** block and choose **Library Contact** in the block settings. Confirm the preview shows the form, then publish the page.
3. Repeat on a page named **Get in touch**. Open both pages signed out and submit a different test message from each.
4. In **Forms → Entries**, filter by **Library Contact** and find both submissions. Edit a field label in the library, save the form and reload both pages to see the change. If the pages are cached, purge them before reloading.

<img src="/assets/img/screenshots/learn/form-reference.webp" width="1280" height="900" alt="The Form Reference block previews the form on Contact us with Library Contact selected in its settings." loading="lazy">

## Try it yourself

Switch the library form to draft and purge the placement pages if they are cached. Reload both pages as a signed-out visitor and check that the forms are gone. Editors who can edit the form see an unpublished preview. Publish it again to reopen submissions.

## Going further

[Use the same form in Elementor or the Classic Editor](/learn/03-confirmation-and-layout/embed-in-elementor-or-classic/).
