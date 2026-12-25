---
title: More notifications and merge tags
module: 05-email
level: Intermediate
minutes: 10
objectives: ["Add a notification to one form.", "Insert submitted values into the subject and message using field names.", "Set Reply to to the submitted Email field value."]
prerequisites: ["/learn/05-email/default-notification/", "/learn/02-fields/field-settings/"]
docs: ["/docs/classes/Formwright-Merge-Tags", "/docs/hooks/#formwright_merge_tags"]
since: 1.0.0
---

## Why it matters

One form can notify several teams with different messages. A merge tag is a placeholder such as `{field:subject}`. Formwright replaces it with the value from the field named `subject` each time it builds the email.

## Step by step

1. Edit your published practice page made with the **Contact form** pattern. In **List View**, select the parent **Form** block. In the **Block** sidebar, open **Notifications** and select **Add notification**. **Notification 1** appears with **Send this notification** already on. With several notifications, **Move up** and **Move down** change their order.
2. Put a mailbox you control in **To**. Leave **Cc** and **Bcc** empty for this test. In **Subject**, type `Contact request: ` with a space at the end. Under the box, select **Merge tags** and then **Subject (subject)**. The box now reads `Contact request: {field:subject}`.
3. In **Message**, enter `Message from {field:name}` on the first line and `{field:message}` on the next line. Set **Format** to **Plain text**.
4. Set **Reply to** to `{field:email}`; type this one, as **Reply to** has no **Merge tags** button. The **To**, **Subject** and **Message** boxes have the button. It lists your fields and general tags, and inserts at the cursor. In **To**, it offers only Email fields. Each tag uses the **Field name** from the field’s block settings. For this pattern the **Email** field’s name is `email`.
5. Save the page. Submit the form with **Opening hours** in **Subject**. Check that the custom notification has **Contact request: Opening hours** as its subject, the sample name and message in its body, and the submitted address as the reply address. With **Email the site default recipient** still on, the form also sends the default notification.

<img src="/assets/img/screenshots/learn/email-notification-editor.webp" width="280" height="1050" alt="The Notifications panel with Notification 1, a recipient, field tags in Subject, Reply to and Message, Merge tags buttons, Plain text selected and the Add notification button." loading="lazy">

## Try it yourself

Set **Subject** to `New request from {field:name}` and submit a sample with a different name. Compare the subject of the custom notification with the default notification’s subject.

## Check your understanding

<details>
<summary>Which part of a field block gives you the name to put in a field tag?</summary>
<p>Use the Field name setting. For example, a field called subject uses the tag {field:subject}.</p>
</details>

<details>
<summary>What happens to the default notification when you add another notification?</summary>
<p>It continues to send as long as Email the site default recipient stays on.</p>
</details>

<details>
<summary>Who receives the message when To is a team mailbox and Reply to is {field:email}?</summary>
<p>The team receives the message. Its email app can use the submitted address when someone replies.</p>
</details>

## Going further

Use `{form:title}` for the form title or `{all_fields}` for a summary of all submitted fields.
