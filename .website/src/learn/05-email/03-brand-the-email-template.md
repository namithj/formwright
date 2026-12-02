---
title: Branding the email template
module: 05-email
level: Intermediate
minutes: 8
objectives: ["Add a logo, accent colour and footer to the HTML template.", "Set the sender name and address for Formwright mail.", "Compare the HTML template setting with a notification’s format."]
prerequisites: ["/learn/05-email/notifications-and-merge-tags/"]
docs: ["/docs/classes/Formwright-Mail-Template#method_wrap", "/docs/classes/Formwright-Mail-Template#method_plain_text"]
since: 1.0.0
---

## Why it matters

A site-wide HTML template gives your notifications a consistent appearance. Your inbox can show the sender name before you open the message, while the logo and footer identify your site inside the message.

## Step by step

1. On your test site, open **Forms → Settings → Email**. Set **From name** to your site’s display name and **From email** to an address your WordPress mail service can send from.
2. Turn on **Use the HTML email template**. Under **Logo**, use **Choose logo** to select an image from the Media Library or upload a test logo.
3. Under **Accent colour**, enter a hex colour such as `#17664e` in **Hex value**. Enter a short sign-off in **Email footer**. Select **Save Changes**.
4. Submit your published practice form with **Email the site default recipient** on. Open its default notification. Check for the sender name, logo and site name at the top, accent colour and footer. You may need to allow images in your email app to see the logo.
5. Turn off **Use the HTML email template**, save, then send a fresh sample. Its default notification still has an HTML body, and the logo, accent and footer from the template disappear. Turn the template back on when you finish.

<img src="/assets/img/screenshots/learn/email-brand-template.webp" width="720" height="445" alt="A captured HTML notification displaying a green Harbor Workshop logo, a green border, the submitted field values and a footer." loading="lazy">

## Try it yourself

Keep the HTML template on and send a sample that triggers both the default notification and the **Plain text** notification from the previous lesson. Compare the two messages. Look for the brand styling in the default notification and the sender name in both.

## Check your understanding

<details>
<summary>Which notifications use the logo and footer?</summary>
<p>Notifications in HTML format use them when Use the HTML email template is on.</p>
</details>

<details>
<summary>How do you make a particular custom notification plain text?</summary>
<p>In the Form block’s Notifications settings, set that row’s Format to Plain text.</p>
</details>

## Going further

Formwright includes a plain-text alternative for its HTML messages so email apps that prefer text can display the message body.
