---
title: Export, erase and use the privacy guide
module: 08-privacy-and-accessibility
level: Advanced
minutes: 12
objectives: ["Find WordPress’s personal data export and erasure tools.", "Review Formwright’s suggested policy text against the settings you use."]
prerequisites: ["/learn/08-privacy-and-accessibility/visitor-data-and-retention/"]
docs: ["/docs/classes/Formwright-Privacy#method_entry_ids", "/docs/classes/Formwright-Privacy#method_export", "/docs/classes/Formwright-Privacy#method_erase", "/docs/classes/Formwright-Privacy#method_add_policy_text"]
since: 1.0.0
---

## Why it matters

Formwright can include matching entries when WordPress handles a personal data request. WordPress also collects suggested privacy policy text from plugins, so you can check your policy against the settings and forms you actually use.

## Step by step

1. On your practice site, open **Forms → Settings → Privacy**. Check **Include entries in WordPress personal data exports** and **Include entries in WordPress personal data erasure**. Both are on by default. If you change either checkbox, choose **Save Changes**.
2. Use a published practice form with an **Email** field and entry storage enabled. In the **Form** block’s **Submission** settings, you can set **Store entries** to **Always**. Open the published form signed out and submit with the address `privacy-guide@example.com` in the **Email** field. Formwright can match a request by an Email field in the saved entry or by the WordPress account linked to an entry.
3. As an administrator, open **Tools → Export Personal Data**. Enter the sample address under **Add Data Export Request**. For this disposable test, clear **Send personal data export confirmation email.** and choose **Send Request**. Reveal the actions in the request row, then choose **Download personal data** and open the report in the downloaded ZIP to find the Formwright entry. The report also includes the entry’s notes. If Formwright emailed that address, for example with an autoresponder, a **Formwright mail log** section lists the date, subject and result of those emails, while the log still has them.
4. Open **Tools → Erase Personal Data** and enter the same disposable address. Clear **Send personal data erasure confirmation email.** and choose **Send Request**. Choose **Erase personal data** in the request row and confirm if prompted. Then check **Forms → Entries** to verify the practice entry is gone. The eraser also deletes the mail log rows of erased entries and rows that name the address. For actual requests, use WordPress’s confirmation workflow to verify the requester.
5. Open **Settings → Privacy → Policy Guide** and expand **Formwright**. Review the text under **Contact forms (Formwright)**. Compare it with the fields you ask visitors to fill, the information you store, your retention period and any email notifications. Edit your site’s privacy policy to reflect what actually happens.

<figure>
  <img src="/assets/img/screenshots/learn/privacy-policy-guide.webp" width="798" height="359" loading="lazy" alt="The expanded Formwright section of the WordPress Privacy Policy Guide shows suggested text under Contact forms (Formwright).">
  <figcaption>WordPress shows suggested Formwright policy text in the Policy Guide.</figcaption>
</figure>

The **Export CSV** and **Export JSON** buttons on the Entries screen download a filtered list of submissions. Use WordPress’s personal data tools when handling a request for a specific person’s data.

## Try it yourself

Compare the exported Formwright section to the practice entry you sent. Then repeat the export after erasing the sample entry and verify the report no longer includes that entry. Keep this exercise on a disposable site and use a fresh sample address each time.

## Check your understanding

<details>
  <summary>How can WordPress find the entry from a visitor who was signed out?</summary>
  <p>Formwright can match the requested email address to a value in an Email field in the saved entry.</p>
</details>

<details>
  <summary>Where is the suggested policy wording?</summary>
  <p>Open <strong>Settings → Privacy → Policy Guide</strong> and expand <strong>Formwright</strong>.</p>
</details>

## Going further

[Review what goes into a saved entry and when it is deleted](/learn/08-privacy-and-accessibility/visitor-data-and-retention/).
