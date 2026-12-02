---
title: The default notification
module: 05-email
level: Intermediate
minutes: 8
objectives: ["Find the default recipient for new form submissions.", "Route the default notification to mailboxes you control.", "Check that a test submission appears in Entries."]
prerequisites: ["/learn/04-entries/entries-after-form-changes/"]
docs: ["/docs/classes/Formwright-Mailer", "/docs/hooks/#formwright_mail_sent"]
since: 1.0.0
---

## Why it matters

The default notification gives your team a copy of a submission. Its recipient is a site setting. You can point forms that use the default notification to the same shared inbox, and the saved entry stays available if email delivery fails while entry storage is enabled.

## Step by step

1. On a test site, publish a page with the **Contact form** pattern. In the editor, select the parent **Form** block. Open **Notifications** in the **Block** sidebar and check that **Email the site default recipient** is on.
2. Go to **Forms → Settings → Email**. When **Send notifications to** is empty, Formwright uses the **Administration Email Address** from WordPress **Settings → General**.
3. Enter a test mailbox you control in **Send notifications to**. To send to multiple mailboxes, separate the addresses with commas. Select **Save Changes**. This change applies to every form that uses the default notification.
4. Submit the published form using sample details. In your inbox or local mail catcher, look for a subject that starts with **New submission:** followed by the form title. The message contains the submitted values.
5. Go to **Forms → Entries** and find the sample entry. If the entry appears and the message is missing, check the configured addresses, the receiving mailbox’s spam folder, and your test site’s WordPress mail setup.

<img src="/assets/img/screenshots/learn/email-default-settings.webp" width="1010" height="503" alt="The Email settings tab with two test addresses separated by a comma in Send notifications to." loading="lazy">

## Try it yourself

On your test site, add a second test mailbox to **Send notifications to**. Submit a fresh sample and look for the same notification in both mailboxes and one matching entry in **Forms → Entries**. Restore the original setting when you finish.

## Check your understanding

<details>
<summary>Who receives the default notification if Send notifications to is empty?</summary>
<p>The address in the WordPress Administration Email Address setting.</p>
</details>

<details>
<summary>Where can you find a submission when mail delivery fails and entry storage is enabled?</summary>
<p>Go to Forms → Entries. Formwright saves the entry before it attempts to send the message.</p>
</details>

## Going further

[Find and open a saved entry](/learn/04-entries/entries-screen/).
