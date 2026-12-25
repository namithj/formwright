---
title: Visitor data and retention
module: 08-privacy-and-accessibility
level: Advanced
minutes: 10
objectives: ["Find the settings that control IP address and browser information on saved entries.", "Set a retention period and explain when WordPress applies it."]
prerequisites: ["/learn/04-entries/entries-screen/"]
docs: ["/docs/classes/Formwright-Entries-Repository#method_insert", "/docs/classes/Formwright-Retention#method_run", "/docs/hooks/#formwright_client_ip"]
since: 1.0.0
---

## Why it matters

A saved entry includes the answers visitors submit and details such as the date and the form’s source. Formwright can also save the visitor’s IP address and user agent, a string describing their browser. Both options are off by default. Formwright still uses a hashed key derived from the IP address to limit repeated submissions when IP address storage is off. Decide which details you need and how long to keep the entries.

## Step by step

1. On your practice site, sign in as a WordPress administrator. Open **Forms → Settings → Privacy**.
2. Find **Save the visitor IP address** and **Save the visitor browser (user agent)**. These settings apply when Formwright creates an entry. When stored, the values appear as **IP address** and **Browser** in the entry details. If you clear them after using them, earlier entries keep the data they already contain until you delete those entries.
3. In **Delete entries after (days)**, enter a practice value such as `30`, then choose **Save Changes**. Formwright’s daily WordPress scheduled task deletes entries older than that many days, including their field values. The rule covers all entry statuses, including spam and trash. A value of `0` keeps entries until you delete them.
4. Reopen the **Privacy** tab and verify the saved settings. Use your practice site with disposable entries because the next scheduled cleanup can delete all entries outside the retention period.

<figure>
  <img src="/assets/img/screenshots/learn/privacy-retention-settings.webp" width="848" height="529" loading="lazy" alt="The Formwright Privacy tab shows separate toggles for saving IP addresses and user agents and a Delete entries after (days) field set to zero.">
  <figcaption>Set visitor metadata and entry retention on the Privacy tab.</figcaption>
</figure>

## The mail log

From 1.2.0, Formwright also records each email it tries to send: the time, recipients, subject, headers, result and any error. Headers can include a visitor’s address, for example as **Reply to**. For a resend or a test email it records which user asked. Subjects can contain what visitors typed if you put field tags in them.

The message text is not stored unless you turn on **Keep the message text in the mail log** under **Forms → Settings → Email**. Log rows are deleted after 30 days. **Delete entries after (days)** does not change that period.

## Remove data when uninstalling

Formwright keeps its data when you deactivate or delete the plugin by default. To remove the site’s entries, library forms and plugin settings when you delete Formwright, turn on **Delete Formwright data on uninstall** under **Forms → Settings → Advanced** and choose **Save Changes** before deactivating and deleting the plugin under **Plugins → Installed Plugins**. The setting applies separately to each site on a multisite network.

<img src="/assets/img/screenshots/learn/uninstall-setting.webp" width="912" height="105" loading="lazy" alt="The Advanced tab shows the Delete Formwright data on uninstall checkbox cleared.">

## Try it yourself

Write down the existing settings on the practice site. Leave IP and browser storage off, set retention to `30` days and submit a new practice entry. Find it under **Forms → Entries**. The entry is new enough to stay within that period. Restore the settings you recorded when you finish.

## Check your understanding

<details>
  <summary>What happens to the IP address already stored on an entry when you clear the IP checkbox?</summary>
  <p>The entry keeps its stored address. The checkbox controls storage on new entries.</p>
</details>

<details>
  <summary>Does a limit of 30 days delete entries at the moment they turn 30 days old?</summary>
  <p>The daily task deletes entries once they are older than 30 days and a cleanup runs.</p>
</details>

<details>
  <summary>Can Formwright still limit repeated submissions when IP address storage is off?</summary>
  <p>Yes. Rate limiting uses a hashed key derived from the IP address, separately from the entry’s IP field.</p>
</details>

## Going further

[Review the policy guide and walk through a personal data request](/learn/08-privacy-and-accessibility/export-erase-and-privacy-guide/).
