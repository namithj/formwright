---
title: Set up a field
module: 02-fields
level: Beginner
minutes: 9
objectives: ["Distinguish a field's visible label from its saved name.", "Use Required, Help text, Placeholder and Default value to guide a visitor.", "Set a field's width and check it at two screen sizes."]
prerequisites: ["/learn/02-fields/twelve-field-blocks/"]
docs: ["/docs/classes/Formwright-Field-Types#method_common_attributes"]
since: 1.0.0
---
## Why it matters

A clear label tells visitors what to enter. The field name identifies their answer in entries and emails, so you can keep it stable when you improve the wording. Help text, placeholder and default value each give visitors a different kind of guidance.

## Step by step

1. Edit the practice page and select the **Subject** Text field. Open **Settings** in the editor toolbar if needed and choose the **Block** tab. The **Field** panel holds the main settings.
2. Set **Label** to `Enquiry subject`. Keep **Field name** as `subject` so it still identifies the same answer in entries and emails. A new field can derive its name from the label. Use a different field name for each field in the form.
3. Turn on **Required**. Set **Help text** to `Summarise your request in a few words.` and **Placeholder** to `For example, Opening hours`. The help text stays visible below the field. The placeholder appears inside the empty field and disappears when a visitor enters something.
4. Set **Default value** to `Opening hours`. A default pre-fills an actual answer. Visitors can replace it, and Formwright submits it if they leave it in place.

   <img src="/assets/img/screenshots/learn/fields-settings.webp" width="1280" height="900" loading="lazy" alt="The selected Text field with Enquiry subject as the label, subject as the field name, and Required, Help text, Placeholder and Default value in the Block settings">

5. Open **More options** and set **Width** to **50%**. That's half the form's width on wider screens. Fields take the full width on phones. This panel also contains **Autocomplete** for fields that support it. For example, an Email field can use `email` to help the browser suggest a saved address.
6. Save, open the published page and check that Enquiry subject starts with Opening hours. Clear the value to see the placeholder. Check that the help text remains visible and use a narrow browser window to see the field at full width.

## Try it yourself

Clear **Default value** in the editor and save again. Read the published form with the field empty. Try submitting after completing the other required fields. Formwright should ask for a subject even though the placeholder is visible. Enter your own subject and submit again.

## Check your understanding

<details>
<summary>Which setting supplies the answer when a visitor leaves the pre-filled text in place?</summary>
<p>Default value supplies an actual answer. A placeholder is an example shown inside an empty field.</p>
</details>

<details>
<summary>Where should an instruction stay visible while someone types?</summary>
<p>Put it in Help text, so visitors can refer to it while entering their answer.</p>
</details>

<details>
<summary>Which setting can you edit to improve the wording without changing the field's name?</summary>
<p>Update Label and keep Field name unchanged.</p>
</details>

## Going further

Use [limits and validation](/learn/02-fields/limits-and-validation/) to make the rules for an answer more specific.
