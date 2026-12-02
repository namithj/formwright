---
title: The submit button and confirmation blocks
module: 03-confirmation-and-layout
level: Beginner
minutes: 8
objectives: ["Change the text on the submit button.", "Edit the message visitors see after a successful submission.", "Check the result on a published page."]
prerequisites: ["/learn/01-foundations/publish-and-test/"]
docs: ["/docs/classes/Formwright-Confirmation#method_build", "/docs/hooks/#formwright_submission_complete"]
since: 1.0.0
---

## Why it matters

The button tells visitors what will happen when they send the form. The confirmation tells them the form received their message and gives them a next step. Edit both where you build the form so they describe the same action.

## Step by step

1. Open the contact page in the block editor. Open **List View**, expand **Form**, and select **Submit button**.
2. In the **Block** settings sidebar, change **Button text** to **Send my message**.
3. Select **Form** in List View. In the Form settings, set **After submitting** to **Show the confirmation message**.
4. Click **Preview confirmation** in the Form block toolbar. In the canvas, edit the paragraph under **Confirmation message** to say **Thanks for your message.**
5. Select the outer **Form** again in List View. Click **Preview confirmation** in its toolbar to hide the confirmation preview, then save the page.
6. Open the published page and send a test message with sample details. Check that the button says **Send my message** and that the new confirmation appears after you submit.

<img src="/assets/img/screenshots/learn/layout-confirmation.webp" width="1280" height="900" alt="The Form block toolbar with Preview confirmation selected and the confirmation paragraph visible in the editor." loading="lazy">

## Try it yourself

Add a second sentence to the confirmation that gives a realistic next step, such as “We'll reply to the email address you entered.” Submit a fresh test message and check that both sentences appear.

## Check your understanding

<details>
<summary>Which control changes the words on the button?</summary>
<p>Select the Submit button block and edit Button text in the Block settings.</p>
</details>

<details>
<summary>Which toolbar control makes the confirmation paragraph visible for editing?</summary>
<p>Select the outer Form block and choose Preview confirmation.</p>
</details>

## Going further

[Review the full submission test](/learn/01-foundations/publish-and-test/).
