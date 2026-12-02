---
title: Add consent and hidden fields
module: 02-fields
level: Beginner
minutes: 9
objectives: ["Set up a box visitors tick to record an agreement.", "Attach a fixed label to a submission with a Hidden field.", "Check both values in the saved entry."]
prerequisites: ["/learn/02-fields/limits-and-validation/"]
docs: ["/docs/classes/Formwright-Hidden-Value"]
since: 1.0.0
---
## Why it matters

A Consent checkbox gives visitors a deliberate action to record an agreement. A Hidden field adds context you already know, such as the name of a campaign. Formwright saves that context with the answers.

## Step by step

1. Edit the practice contact page. Add a **Consent checkbox** inside the **Form**, before the submit button. In its **Field** panel, set **Label** to `Contact agreement`. Set **Consent text** to `I agree to be contacted about this request.` Visitors see the consent text next to the checkbox.
2. Turn on **Required** for this exercise. This setting makes visitors tick the box before the form can be submitted. Use optional consent for an agreement the visitor can decline while still using the form.
3. Add a **Hidden field** inside the same **Form**. In its **Field** panel, set **Label (for you)** to `Campaign`, **Field name** to `campaign` and **Value** to `fields-practice`. Use values you would be comfortable showing publicly, since a hidden field can be inspected in the page source. Formwright calculates the value on the server when someone submits.

   <img src="/assets/img/screenshots/learn/fields-hidden.webp" width="1280" height="900" loading="lazy" alt="Hidden field selected in the editor with Campaign as its label, campaign as the field name and fields-practice as its value">

4. Save and open the published page. Complete the other required fields with sample data and submit with the consent box unticked. The form asks you to tick it. Tick the box and submit again. Look for the confirmation.
5. In the dashboard, open **Forms → Entries** and select your new submission. Check the Contact agreement and Campaign rows. The agreement should have a saved value and Campaign should display `fields-practice`.

## Try it yourself

Set the hidden field's **Value** to `{post:title}` on the practice contact page, save and send a fresh test entry. The new entry's Campaign value should match the page title. You can restore the original value when you finish.

## Check your understanding

<details>
<summary>Which setting supplies the words beside the consent checkbox?</summary>
<p>Set Consent text to the words you want visitors to read before they tick the box.</p>
</details>

<details>
<summary>Which field adds a campaign label without asking visitors to type it?</summary>
<p>A Hidden field saves the value you set for that field. Use a value that can be public.</p>
</details>

## Going further

Review [how to test a published submission](/learn/01-foundations/publish-and-test/) with both fields in place.
