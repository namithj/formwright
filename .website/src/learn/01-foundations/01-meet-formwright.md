---
title: Meet Formwright
module: 01-foundations
level: Beginner
minutes: 4
objectives: ["Recognise the Form block and its main parts.", "Explain what a visitor sees and where a submission goes."]
prerequisites: []
docs: ["/docs/classes/Formwright-Block-Configs#method_form_template"]
since: 1.0.0
---

## Why it matters

Formwright adds a **Form** block to the WordPress block editor. The block holds the fields, the submit button and the confirmation together. You edit them alongside the rest of your page, and the form uses your theme's fonts, colours and spacing.

## Step by step

1. On the [Formwright homepage](/), choose **Try in WordPress Playground**. The demo opens a contact page in the WordPress editor. The plugin is already active in this practice site.
2. Find the form under **Get in touch**. **Name**, **Email**, **Subject** and **Message** are field blocks. **Send message** is the submit button.
3. Open **Document Overview** in the editor toolbar. In the **List View** tab, select **Form**. Choose **Settings** in the toolbar if the settings sidebar is closed, then look at its **Block** tab.
4. On a published page, a visitor fills in the fields and selects **Send message**. A successful submission displays the form's confirmation. By default, Formwright saves a copy under **Forms → Entries** before attempting to send the email notification.

<figure>
  <img src="/assets/img/screenshots/block-editor.webp" width="1280" height="900" loading="lazy" alt="The selected Form block in the page editor contains four fields and a Send message button, with Form settings in the sidebar.">
  <figcaption>The Form block groups the fields, the button and the confirmation.</figcaption>
</figure>

## Try it yourself

Compare the form in the editor with the screenshot of the published form on the [homepage](/). Point out the parts that collect information and the part that sends it.

## Check your understanding

<details>
  <summary>Where do you edit the fields of a form?</summary>
  <p>Open the page in the WordPress block editor and select the field block inside the Form block.</p>
</details>

<details>
  <summary>Where can you find a saved message if the email never arrives?</summary>
  <p>In the WordPress dashboard under <strong>Forms → Entries</strong>.</p>
</details>

## Going further

Keep the demo open if you'd like to practise before installing Formwright. Any changes you make in that practice site belong to the Playground instance.
