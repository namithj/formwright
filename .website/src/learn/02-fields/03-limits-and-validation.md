---
title: Set limits and test validation
module: 02-fields
level: Beginner
minutes: 13
objectives: ["Set length, number range and choice limits on the relevant blocks.", "Use a text pattern and explain the expected format in an error message.", "Test answers on both sides of a rule."]
prerequisites: ["/learn/02-fields/field-settings/"]
docs: ["/docs/classes/Formwright-Validator#method_check", "/docs/hooks/#formwright_validate_field"]
since: 1.0.0
---
## Why it matters

A validation rule is a requirement Formwright checks before accepting an answer. Give visitors enough information to meet the rule and test what happens when they miss it. The available limits depend on the kind of field.

## Step by step

1. On the practice contact page, select **Enquiry subject**. In its **Field** panel, set **Shortest answer (characters)** to `3` and **Longest answer (characters)** to `20`. Update **Help text** to `Use 3 to 20 characters.` These controls use `0` to leave that limit unset.
2. Insert a **Number field** inside the form before the submit button and give it the label `Guests`. Set **Smallest number** to `1`, **Largest number** to `4` and **Step** to `1`. Add the help text `Enter 1 to 4 guests.` The permitted values are 1, 2, 3 and 4. A Date field has its own range controls called **Earliest date** and **Latest date**.
3. Add a **Text field** labelled `Reference code`. Under **More options**, put `[A-Z]{3}[0-9]{2}` in **Pattern**. The whole answer must contain three uppercase letters followed by two digits. Enter `Use three uppercase letters and two digits, such as ABC12.` in **Message when the pattern does not match**. Use the same wording in **Help text** under **Field** so visitors can see it before submitting.
4. Add a **Checkboxes field** labelled `Activities`. In **Options**, add Tour with value `tour`, Workshop with value `workshop` and Q&A with value `questions`. In **Field**, set **Fewest choices** to `1` and **Most choices** to `2`. An optional group can still be left empty. Turn on **Required** if visitors must make a choice.
5. Save and open the published page. Fill the other required fields, then enter `Hi` for Enquiry subject, `5` for Guests and `abc12` for Reference code. Tick all three Activities and submit. Find the errors in the summary and beside the affected fields.

   <img src="/assets/img/screenshots/learn/fields-validation.webp" width="960" height="900" loading="lazy" alt="Published form showing the error summary for a short subject, an out-of-range guest count, a reference code in the wrong format and too many choices">

6. Change those answers to `Opening hours`, `4`, `ABC12` and two activities. Submit again and check for the confirmation.

## Try it yourself

Reload the form and test Guests with `0` and `1` in separate attempts. Keep the other answers valid. Explain why the first number fails and the second passes. Try a blank Activities group to see how **Required** changes what passes.

## Check your understanding

<details>
<summary>Where do you set the upper limit for a Number field?</summary>
<p>Use Largest number in the Field panel.</p>
</details>

<details>
<summary>Which answers fit <code>[A-Z]{3}[0-9]{2}</code>?</summary>
<p>ABC12 fits. The pattern expects exactly three uppercase letters, then two digits. abc12 and ABC123 each break that rule.</p>
</details>

<details>
<summary>How do you require at least one choice in a Checkboxes field?</summary>
<p>Turn on Required to reject an empty answer. Use Fewest choices when visitors must pick more than one.</p>
</details>

## Going further

[Add a consent checkbox and a hidden field](/learn/02-fields/consent-and-hidden-fields/).
