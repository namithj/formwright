---
title: Publish and test a submission
module: 01-foundations
level: Beginner
minutes: 8
objectives: ["Publish your practice page and send a test message.", "Verify the visitor confirmation and the saved entry."]
prerequisites: ["/learn/01-foundations/first-form-from-a-pattern/"]
docs: ["/docs/classes/Formwright-Submission#method_handle", "/docs/hooks/#formwright_entry_saved"]
since: 1.0.0
---

## Why it matters

Test the published form from the visitor's view, then look for the saved entry from the dashboard. The confirmation checks what the visitor sees, and the entry shows what Formwright recorded.

## Step by step

1. Open your **Practice Contact** draft. Choose **Publish**, then confirm with **Publish** in the panel that opens. Choose **View Page**.
2. Fill in **Name**, **Email** and **Message**. Use practice data such as **Robin Example** and **robin@example.com**. Add **Practice submission** in **Subject** and type a message you can recognise later.
3. Choose **Send message**. Look for the confirmation **Thanks! We'll be in touch.**
4. Return to the WordPress dashboard. Open **Forms → Entries** and find your test submission near the top of the list. Open it and compare the saved values with the ones you entered.

<figure>
  <img src="/assets/img/screenshots/learn/foundations-confirmation.webp" width="800" height="345" loading="lazy" alt="The published Practice Contact page displays the thank-you message below the Send us a message heading.">
  <figcaption>The confirmation appears on the published page after submitting.</figcaption>
</figure>

## Try it yourself

Reload the published page and send another practice message with a different subject and message. Find both entries in the dashboard and tell them apart by their saved values.

## Check your understanding

<details>
  <summary>Which screen shows what Formwright saved?</summary>
  <p>Open <strong>Forms → Entries</strong> and select the entry for your test message.</p>
</details>

<details>
  <summary>You can see the entry, but no email arrived. What did the test confirm?</summary>
  <p>Formwright received and saved the submission. Check email delivery separately if you need a notification.</p>
</details>

## Going further

Keep the practice page and test entries for the [next modules](/learn/). You can use them when you explore field settings and the Entries screen.
