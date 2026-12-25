---
title: Check that your email arrives
module: 05-email
level: Intermediate
minutes: 14
objectives: ["Tell apart a stored entry, a message accepted by WordPress mail, a transport error and a confirmed delivery.", "Read the emails on an entry and in the Mail log.", "Send a test email and resend a notification."]
prerequisites: ["/learn/05-email/email-visitors-and-limits/"]
docs: ["/docs/classes/Formwright-Mail-Log", "/docs/classes/Formwright-Mail-Resend", "/docs/classes/Formwright-Mailer"]
since: 1.2.0
---

## Why it matters

“The email did not arrive” can mean several things. Check four things, one at a time:

1. **Stored:** the entry was saved on your site.
2. **Accepted:** WordPress mail took the message for sending.
3. **Failed:** sending reported a transport error.
4. **Received:** the recipient says the message arrived.

**Accepted is not delivered.** A mail server can still reject the message, or an inbox can file it as spam.

## Step by step

Use a practice site with the **Contact form** pattern published and entry storage on. Sign in as an administrator.

### Send a test email

1. Open **Forms → Settings → Email**. Put a mailbox you control in **Send notifications to**. If your site runs at an address such as `localhost`, also fill in **From email** with an address such as `hello@example.org`. Select **Save Changes**.
2. Select **Send a test email**. It goes to the email address of your own user account, using the saved settings.
3. Read the notice. **WordPress accepted the test email** means it was handed over for sending. **WordPress could not send the test email** comes with the link **See the reason in the mail log**.

<img src="/assets/img/screenshots/learn/email-test-send.webp" width="960" height="270" alt="The end of the Email settings tab with the checkboxes for failure warnings and message text, and the Send a test email button." loading="lazy">

### Check 1: the entry was stored

4. Signed out, submit the practice form with made-up details. Then open **Forms → Entries**. The new entry in the list shows that your site stored the submission. It says nothing yet about email.

### Check 2: WordPress mail accepted the message

5. Open the entry. Find **Emails sent for this entry**. Each row shows the date, which email it was, the recipients and subject, and the result. **Accepted by WordPress mail** is the result you want here.

### Check 3: sending reported an error

6. To see a failure, use a practice site only. Create the file `wp-content/mu-plugins/break-mail.php` with these lines. They remove the sender address, so every email on the site fails.

   ```php
   <?php
   add_filter( 'wp_mail_from', '__return_empty_string' );
   ```

7. Submit the form again. Open **Forms → Entries**. A notice says **Formwright could not send at least one email in the last 24 hours.** Select **See the failed emails**. This opens the **Mail log** with the **Failed** filter. The entry was still stored.
8. In the **Mail log**, choose **All results** and **Filter** to see every message. You can also filter by form. The **Result** column is **Accepted by WordPress mail**, **Failed** or **Skipped or dropped**. A failed row shows the error text. **Skipped or dropped** means a message or a recipient was held back, for example by a limit on mail to visitors. You can reach the log later with the **Mail log** link above the Entries list.

<img src="/assets/img/screenshots/learn/email-mail-log.webp" width="1100" height="760" alt="The Mail log with a failure warning, result and form filters, and rows marked Accepted by WordPress mail or Failed. One row was resent by admin." loading="lazy">

9. Delete `break-mail.php`. Open the failed entry and select **Resend** on the failed row. A new row marked **(resent)** appears. The old row stays.

<img src="/assets/img/screenshots/learn/email-entry-panel.webp" width="778" height="245" alt="Emails sent for this entry shows a failed default notification and a resent one accepted by WordPress mail, each with a Resend button." loading="lazy">

### Check 4: the recipient confirms

10. Open the recipient’s inbox and its spam folder. If the mailbox belongs to someone else, ask them. Only this check shows that the message arrived.

## About Resend

- You need permission to edit entries. By default, that means administrators.
- The email is built again from the stored answers and the form’s **current** settings. If you correct a wrong address in the form and save it, the resend uses the new address.
- Before sending, Formwright compares the current recipient with the address shown on the row. If they differ, or the row says **Log expired**, nothing is sent yet. The screen names who the email would go to. Select **Send to the new recipients** to confirm.
- Spam and trashed entries have no **Resend** button and are never emailed.
- A resend can be refused. This happens if the form can no longer be found, or it has no active notification in that position.
- Formwright finds an extra notification by its position, such as **Notification 1**. If you have moved or removed notifications since, **Resend** may send a different message. Check the form first.
- Mail to an address a visitor typed stays under the visitor limits from the previous lesson.

## How long the log is kept

Log rows are deleted after 30 days by a daily task. The entry then still lists the email and its result, but shows **Log expired** in place of the recipients and subject. See [Visitor data and retention](/learn/08-privacy-and-accessibility/visitor-data-and-retention/) for what the log stores.

The **Mail log** screen also has a short note about how your site sends mail. It may name a mail plugin, say **another plugin**, or give a tip about the server’s own mail function. It only looks at what is active. It does not test delivery. If your messages fail or go to spam, ask your host how outgoing mail should be set up.

## Try it yourself

On the practice site, send a test email, then find it in the **Mail log**. Its **Form** column says **Test email** and it has no entry.

## Check your understanding

<details>
<summary>An entry is listed but no message arrived. What has the list proved?</summary>
<p>Only that the submission was stored. Check the entry’s emails next, then the recipient’s inbox and spam folder.</p>
</details>

<details>
<summary>Does Accepted by WordPress mail mean delivered?</summary>
<p>No. It means the message was handed over for sending. Only the recipient can confirm that it arrived.</p>
</details>

<details>
<summary>You fixed a typo in a notification’s address. Which address does Resend use?</summary>
<p>The corrected one. Resend uses the form’s current settings.</p>
</details>

## Going further

Developers can react to sending with the [formwright_mail_sent hook](/docs/hooks/#formwright_mail_sent).
