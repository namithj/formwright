---
title: An entry after the form changes
module: 04-entries
level: Intermediate
minutes: 9
objectives: ["Change the visible label of a field on a published practice form.", "Compare entries sent before and after the edit.", "Explain which field labels an entry shows."]
prerequisites: ["/learn/02-fields/field-settings/", "/learn/04-entries/manage-entries/"]
docs: ["/docs/classes/Formwright-Schema-Store", "/docs/classes/Formwright-Entry-Presenter#method_fields"]
since: 1.0.0
---

## Why it matters

You may want to improve a label after a form has received submissions. Formwright keeps the field labels and values from the form as it was when each entry was sent. This lets you interpret an old answer in the context in which you received it.

## Step by step

1. Create a new page called **Entry history practice**. Insert **Contact form** from **Patterns → Forms**, then publish the page.
2. Open the new page and submit sample details with **Course Before** in **Name** and **Before the edit** in **Subject**. In **Forms → Entries**, open the submission and note the **Entry #** shown at the top.
3. Edit **Entry history practice** and select the field labelled **Subject** in the editor canvas. In the **Block** settings change its **Label** to **Topic**. Keep its **Field name** as **subject** and save the page.
4. Open the published page again. Submit another test entry with **Course After** in **Name** and **After the edit** in **Topic**.
5. In **Forms → Entries**, use the **Course Before** summary to open the earlier entry. Confirm the entry number you noted. The table still shows **Subject** and **Before the edit**.
6. Open **Course After** and compare. The table shows **Topic** and **After the edit**.

<img src="/assets/img/screenshots/learn/entries-old-label.webp" width="1280" height="900" alt="The submitted values table for an earlier entry still includes a row labelled Subject." loading="lazy">

## Try it yourself

On the practice form, change **Topic** to **Message topic** and send one more submission. Open each of the three entries and write down its label and value. Check that they match the form each visitor saw.

## Check your understanding

<details>
<summary>What label appears on the entry you sent before changing Subject to Topic?</summary>
<p>Subject. The earlier entry keeps the label and value from when it was submitted.</p>
</details>

<details>
<summary>When does the Topic label first appear in entry details?</summary>
<p>It appears on an entry sent after you save the form with the new label.</p>
</details>

## Going further

[Review how field labels and names work](/learn/02-fields/field-settings/).
