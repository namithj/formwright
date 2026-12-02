---
title: Add a server-side field rule
module: 09-for-developers
level: Advanced
minutes: 12
objectives: ["Use formwright_validate_field to compare two fields on one form.", "Keep built-in validation messages and test a matching and a mismatching answer."]
prerequisites: ["/learn/09-for-developers/hooks-and-entry-saved/", "/learn/02-fields/limits-and-validation/"]
docs: ["/docs/hooks/#formwright_validate_field", "/docs/classes/Formwright-Validator#method_validate"]
since: 1.0.2
---

## Why it matters

A field rule can depend on another answer. Here, a second Text field asks visitors to re-enter a reference code. Formwright applies your filter on the server, after the field's built-in checks. It calls the filter for each field except Hidden fields.

## Step by step

1. Add two **Text field** blocks to your developer practice form. Under **Field**, set **Label** to `Reference code` on the first field and `Repeat reference code` on the second. Set **Field name** to `reference` on the first and `confirm_reference` on the second. Turn on **Required** for both. Add the help text `Use the same spelling and capitalisation as the first code.` to the repeat field. Save the page.
2. Save the following as `wp-content/mu-plugins/fw-practice-validation.php`, using the effective form ID you copied from the published page. Set the accepted argument count to four so WordPress passes the context.

   ```php
   <?php
   /**
    * Plugin Name: Formwright practice reference validation
    */

   defined( 'ABSPATH' ) || exit;

   add_filter( 'formwright_validate_field', static function ( $error, $value, $field, $context ) {
       if ( null !== $error || '886845bb-e83f-42dc-bb16-382ef59858cd' !== $context->form->form_id
           || 'confirm_reference' !== $field['name'] || 'text' !== $field['type'] ) {
           return $error;
       }

       $reference = $context->values['reference'] ?? '';
       if ( is_string( $reference ) && '' !== $reference && is_string( $value ) && $reference !== $value ) {
           return 'Enter the same reference code as above.';
       }

       return $error;
   }, 10, 4 );
   ```

3. Open the form and enter `EX-42` as the reference code and `ex-42` as the repeated code. Fill the other required fields with practice values and submit. Look for **Enter the same reference code as above.** beside the field and in the error summary. Open **Forms → Entries** and verify the mismatching submission did not create an entry.
   <img src="/assets/img/screenshots/learn/w6-dev-validation.webp" width="646" height="615" loading="lazy" alt="Reference code EX-42 and repeated code ex-42 with the mismatch error beside the field and in the error summary">

4. Change the repeated code to `EX-42` and submit again. Check for the confirmation and a saved entry with both values.

## Try it yourself

Start a fresh submission, fill the other required fields and leave **Repeat reference code** blank. Verify that the built-in required message appears. Remove the practice PHP file when you're done. You can keep the fields to use in the spam exercise.

## Check your understanding

<details>
<summary>How does the callback preserve a required-field error?</summary>
<p>It returns a received error unchanged. The comparison only runs after the field passes its built-in rules.</p>
</details>

<details>
<summary>What identifies the field in the filter?</summary>
<p>The saved <code>name</code> value on the field definition identifies it. Labels visible to visitors can change separately.</p>
</details>

## Going further

Check the argument types before writing a rule for another field. Choice groups can pass a list of strings as the value. See the [validation hook](/docs/hooks/#formwright_validate_field).
