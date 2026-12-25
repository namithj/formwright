---
title: Add notes and print an entry
module: 04-entries
level: Intermediate
minutes: 7
objectives: ["Add an internal note to an entry.", "Print an entry with its notes."]
prerequisites: ["/learn/04-entries/entries-screen/"]
docs: ["/docs/classes/Formwright-Entry-Notes", "/docs/classes/Formwright-Access#method_can"]
since: 1.2.0
---

## Why it matters

A note records what happened after a submission came in, such as a phone call or who will reply. It stays with the entry, so the next person can see it.

## Step by step

1. Submit a practice form with made-up details. Open **Forms → Entries** and open the new entry. You need permission to edit entries to add a note. By default, that means administrators.
2. Under **Notes**, type in **Add a note (only people who can see entries read it)**, for example `Called back. Visit agreed for Saturday at 10.` Select **Add note**.
3. Check for **Note added.** and for your note with your name and the time. A note is plain text of up to 5,000 characters.

<img src="/assets/img/screenshots/learn/entry-notes.webp" width="778" height="319" alt="The Notes box of an entry with one note, its author and time, an empty note field and the Add note button." loading="lazy">

4. Add a second note to see that they are listed oldest first. There is no button to edit or delete a note, so write it with care. To correct one, add another.
5. Select **Print** in the **Entry** box. Your browser’s print dialog opens. Choose a printer or **Save as PDF**, or cancel after checking the preview.
6. In the preview, find the answers, **Emails sent for this entry** and **Notes**. The admin menu, the buttons and the **Entry** box are left out. That box holds the submission date and form name, so add them to a note first if the paper copy needs them.

<img src="/assets/img/screenshots/learn/entry-print.webp" width="982" height="620" alt="The print view of an entry shows its answers, its emails and one note, without menus or buttons." loading="lazy">

## Notes and personal data

Visitors do not see notes on your site. The CSV and JSON exports of the Entries screen leave them out. WordPress’s personal data export does include the notes of a matching entry, and erasing or deleting the entry removes them. Write notes you would be willing to show the person.

## Try it yourself

Add a note with two lines, such as what you agreed and what happens next. Print the entry again and check that both lines appear under **Notes**.

## Check your understanding

<details>
<summary>How do you correct a note with a mistake?</summary>
<p>Add a new note with the correction. Notes cannot be edited or deleted on their own.</p>
</details>

<details>
<summary>Can the person who submitted the form ever see a note?</summary>
<p>Yes, if they request their personal data and the export includes the entry. Its notes are part of the export.</p>
</details>

## Going further

[Review the personal data export and erasure tools](/learn/08-privacy-and-accessibility/export-erase-and-privacy-guide/).
