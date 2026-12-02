---
title: Tour the twelve field blocks
module: 02-fields
level: Beginner
minutes: 8
objectives: ["Choose a field block that fits the answer you want.", "Add a single-choice question to a Form block."]
prerequisites: ["/learn/01-foundations/publish-and-test/"]
docs: ["/docs/classes/Formwright-Field-Types"]
since: 1.0.0
---
## Why it matters

The field you choose tells visitors what kind of answer you expect. A Message field gives them space to explain, while a Radio buttons field makes a short list of answers visible together. The block editor lets you mix both kinds of fields in the same form.

## Step by step

1. Open the practice contact page you published in Foundations. Select its **Subject** field in the editor. This is a **Text field** inside the **Form** block. **Email** and **Message** use their own field blocks.
2. Use this table to find a field by its name in the block inserter.

   <table>
   <caption>Formwright field blocks and their uses</caption>
   <thead>
   <tr><th scope="col">Block</th><th scope="col">Use it for</th></tr>
   </thead>
   <tbody>
   <tr><th scope="row"><strong>Text field</strong></th><td>One line such as a name or subject</td></tr>
   <tr><th scope="row"><strong>Email field</strong></th><td>An email address</td></tr>
   <tr><th scope="row"><strong>Message field</strong></th><td>A longer answer over several lines</td></tr>
   <tr><th scope="row"><strong>Number field</strong></th><td>A quantity such as a guest count</td></tr>
   <tr><th scope="row"><strong>Website field</strong></th><td>A web address starting with <code>https://</code> or <code>http://</code></td></tr>
   <tr><th scope="row"><strong>Phone field</strong></th><td>A telephone number</td></tr>
   <tr><th scope="row"><strong>Date field</strong></th><td>A calendar date</td></tr>
   <tr><th scope="row"><strong>Dropdown field</strong></th><td>One choice from a list, with <strong>Allow several answers</strong> available when needed</td></tr>
   <tr><th scope="row"><strong>Radio buttons field</strong></th><td>A short list of visible choices where the visitor picks one</td></tr>
   <tr><th scope="row"><strong>Checkboxes field</strong></th><td>Several independent choices such as activities to attend</td></tr>
   <tr><th scope="row"><strong>Consent checkbox</strong></th><td>A single agreement the visitor can tick</td></tr>
   <tr><th scope="row"><strong>Hidden field</strong></th><td>A value you supply, such as a campaign label</td></tr>
   </tbody>
   </table>

3. Select **Options** in the Subject block toolbar and choose **Add after**. In the new empty block, type `/Radio buttons field` and choose **Radio buttons field**. This places the new field inside the form, just after Subject.
4. With the new block selected, open **Settings** in the editor toolbar if the sidebar is closed. In the **Block** tab, enter `Preferred reply` in **Label**. Under **Options**, choose **Add option** twice. Enter the value `email` with the label `Email` in the first row, and the value `phone` with the label `Phone` in the second. Use the displayed labels for visitors and distinct values for the answers Formwright saves.

   <img src="/assets/img/screenshots/learn/fields-radio.webp" width="1280" height="900" loading="lazy" alt="Radio buttons field in the editor showing Email and Phone choices and their values in the Options panel">

5. Save the page and open the published version. Choose Email, then Phone. Phone should be the only selected option.

## Try it yourself

Compare the two reply choices with a question that lets visitors select several interests. Pick a block for the interests question from the table, then find it in the inserter. Keep the practice form's original fields and the reply question for the next lesson.

## Check your understanding

<details>
<summary>Which field gives a visitor room to write a few paragraphs?</summary>
<p>The Message field displays a multi-line text area.</p>
</details>

<details>
<summary>Which field would you choose for three visible options when visitors can select only one?</summary>
<p>Use a Radio buttons field. The visitor sees all three options and can select one at a time.</p>
</details>

<details>
<summary>What's the difference between an option's label and value?</summary>
<p>The label is what visitors read. The value is the answer Formwright saves for that option.</p>
</details>

## Going further

Learn how to [change a field's label and other settings](/learn/02-fields/field-settings/).
