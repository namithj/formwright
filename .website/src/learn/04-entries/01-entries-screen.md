---
title: The Entries screen
module: 04-entries
level: Intermediate
minutes: 8
objectives: ["Find submitted entries in WordPress admin.", "Narrow the list by status and form.", "Open a submission to see its values and details."]
prerequisites: ["/learn/01-foundations/publish-and-test/"]
docs: ["/docs/classes/Formwright-Entries-Screen", "/docs/classes/Formwright-Entry-Presenter#method_detail"]
since: 1.0.0
---

## Why it matters

The Entries screen is where you find submissions your site has stored. For example, if a notification email goes missing, you can look up the visitor's message here and carry on with the reply.

## Step by step

1. Send a fresh test submission through your published practice form and leave its entry unopened. Sign in to the practice site as a WordPress administrator and open **Forms → Entries**. The **Entry**, **Form** and **Date** columns show a summary, which form was used and when it was sent.
2. Choose **Unread** above the table to find submissions that are waiting to be read. Other views include **All**, **Read**, **Starred**, **Spam** and **Trash**.
3. To narrow that view to a single form, open **All forms**, choose your contact form and click **Filter**.
4. Click a summary in the **Entry** column. Read the submitted values and check **Submitted** and **Form** in the **Entry** box. If the submission page is available, **Sent from** can show a link to it.
5. Choose **Back to Entries** to return to the list. Formwright marks an unread entry as read when someone with permission to edit entries opens it. Look under **Read** to find it again.

<img src="/assets/img/screenshots/entries.webp" width="1280" height="900" alt="The Entries screen with status views above the table and a form dropdown beside the Filter button." loading="lazy">

## Try it yourself

Send a new test submission with a recognisable name, such as **Practice submission**. Find it using the **Unread** view and the form filter. Open the entry and compare its values with what you sent.

## Check your understanding

<details>
<summary>How do you see unread submissions from just the contact form?</summary>
<p>Choose Unread, select your contact form in the form dropdown and click Filter.</p>
</details>

<details>
<summary>Where can you find an unread entry after you open it as an administrator?</summary>
<p>Use Read. Formwright marks the entry as read when a user with permission to edit entries opens it.</p>
</details>

## Going further

[Search and export entries](/learn/04-entries/filter-and-export-entries/) when you need to find a submitted value or download a filtered view.
