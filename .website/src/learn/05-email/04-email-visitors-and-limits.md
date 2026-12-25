---
title: Mail to visitors and its limits
module: 05-email
level: Intermediate
minutes: 11
objectives: ["Send a short acknowledgement to the address submitted in an Email block.", "Test the ten-minute pause for a repeat recipient.", "Find the per-form daily cap and the per-site hourly cap."]
prerequisites: ["/learn/05-email/notifications-and-merge-tags/", "/learn/05-email/brand-the-email-template/"]
docs: ["/docs/classes/Formwright-Mail-Limits#method_reserve", "/docs/classes/Formwright-Merge-Tags#method_recipient_tags"]
since: 1.0.0
---

## Why it matters

A short acknowledgement can reassure a visitor that their message arrived. Because the visitor supplies the address, Formwright limits how often it sends to that address and how many visitor messages the site and form can send in a period.

## Step by step

1. With Formwright 1.1.0 or later, edit your practice contact form and select its parent **Form** block. Leave **Email the site default recipient** on under **Notifications** so you can check the staff notification.
2. Open **Autoresponder** and turn on **Send an automatic reply**. In **Send to**, choose the form’s **Email** field. Enter `We received your message` in **Subject**. In **Message**, type `Thanks for contacting ` with a space, select **Merge tags** under the box, choose **Site name**, then type a full stop. The message reads `Thanks for contacting {site:name}.` Set **Format** to **Plain text** and save the form.
3. Submit the published form using a test address you control. Check that the new acknowledgement is addressed to that mailbox. Within ten minutes, submit again with the same address and a different value in **Subject**. Expect one acknowledgement for that address, two default notifications and two entries when entry storage is enabled.
4. Open **Forms → Settings → Email** and find **Emails to visitors per form, per day** and **Emails to visitors on the whole site, per hour**. They default to 100 per form per UTC day and 200 across the site per UTC hour. The acknowledgement can be held back by either cap, or by the ten-minute pause for that address on that form.

<img src="/assets/img/screenshots/learn/autoresponder.webp" width="280" height="572" alt="The Autoresponder panel has Email (email) selected under Send to, a subject and message with Merge tags buttons, and Plain text selected." loading="lazy">

<img src="/assets/img/screenshots/learn/email-visitor-caps.webp" width="975" height="216" alt="The Email settings showing the separate per-form daily and whole-site hourly limits for messages to visitors." loading="lazy">

## Try it yourself

On a test site, note your current cap values. Set **Emails to visitors per form, per day** to `1` and select **Save Changes**. After one visitor message has been sent that UTC day, submit the same form with a second test address you control. Look for the saved entry and the default staff notification. The acknowledgement is held back. Restore your original cap after the exercise.

## Check your understanding

<details>
<summary>What happens if the same address is submitted twice within ten minutes on one form?</summary>
<p>Formwright holds back the second visitor-addressed message. With entry storage enabled, a second valid submission with changed values can still appear in Entries.</p>
</details>

<details>
<summary>Which cap can affect mail from two different forms on the same site?</summary>
<p>The site-wide hourly cap. The daily cap is counted separately for each form.</p>
</details>

## Going further

On Formwright 1.0, you can send the same acknowledgement with an extra notification in the **Form** block’s **Notifications** settings. Set its **To** to `{field:email}`, using the field name of an Email block. Visitor-addressed notifications share the same limits as the autoresponder. For staff mail, use a fixed address.
