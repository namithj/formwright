---
title: Storing or discarding spam
module: 06-spam-without-a-captcha
level: Intermediate
minutes: 9
objectives: ["Choose how Formwright handles submissions that it flags as spam.", "Find a kept spam entry and compare it with a discarded submission.", "Describe the confirmation and email behavior in both settings."]
prerequisites: ["/learn/06-spam-without-a-captcha/blocked-words-and-limits/", "/learn/04-entries/manage-entries/"]
docs: ["/docs/classes/Formwright-Submission#method_handle", "/docs/hooks/#formwright_spam_check"]
since: 1.0.0
---

## Why it matters

Keeping flagged submissions in the **Spam** list gives you a chance to review false positives. Discarding them saves storage. Either setting gives the visitor the form’s usual confirmation for a submission judged to be spam and suppresses notification mail.

## Step by step

1. On a test site, open **Forms → Settings → General** and check that **Save entries in the database** is enabled. Use a practice form that follows this setting.
2. On the **Spam** tab, note the current settings. Add `course test offer` on a new line under **Blocked words**. In **What to do with spam**, select **Keep it in the Spam list** and select **Save Changes**.
3. Open the practice form and send a sample after the minimum time. Use **Course Kept Spam** in **Name** and `course test offer` in **Message**. The form shows its usual confirmation. Open **Forms → Entries → Spam** and find **Course Kept Spam**.
4. In the **Spam** settings tab, set **What to do with spam** to **Throw it away**, then select **Save Changes**. Send the practice form again with **Course Discarded Spam** in **Name** and the same phrase in **Message**.
5. Check the confirmation and the entries list. The second attempt shows the usual confirmation and leaves no new record. The earlier **Course Kept Spam** entry stays in the **Spam** list. If you are using a test inbox or mail catcher, confirm that neither submission generated a notification.
6. Restore your original spam handling setting, remove the test phrase and select **Save Changes**.

<img src="/assets/img/screenshots/learn/spam-entries-list.webp" width="1100" height="440" alt="The Spam view in Forms Entries listing the saved Course Kept Spam practice entry." loading="lazy">

## Try it yourself

Open **Course Kept Spam** in **Forms → Entries → Spam** and review the value that matched the phrase. If a legitimate submission has been flagged, the **Not spam** action returns it to the regular entries list. Try that action on the sample, then clean up the practice entry.

## Check your understanding

<details>
<summary>Which setting lets you review a submission that Formwright flagged?</summary>
<p>Choose Keep it in the Spam list and use a form that stores entries.</p>
</details>

<details>
<summary>What does changing the setting to Throw it away do to earlier spam entries?</summary>
<p>Earlier entries remain available in Spam. The change applies to new submissions.</p>
</details>

<details>
<summary>Which handling choice causes a flagged submission to send a notification?</summary>
<p>Both choices suppress the notification.</p>
</details>

## Going further

[Review the available actions for saved entries](/learn/04-entries/manage-entries/).
