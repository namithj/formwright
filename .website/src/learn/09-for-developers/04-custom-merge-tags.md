---
title: Add a custom merge tag
module: 09-for-developers
level: Advanced
minutes: 10
objectives: ["Register a custom plain-text tag for one form.", "Use the custom tag in a confirmation and verify what visitors see."]
prerequisites: ["/learn/09-for-developers/hooks-and-entry-saved/", "/learn/03-confirmation-and-layout/submit-and-confirmation/"]
docs: ["/docs/hooks/#formwright_merge_tags", "/docs/classes/Formwright-Merge-Tags#method_replace", "/docs/classes/Formwright-Merge-Tags#method_recipient_tags"]
since: 1.0.2
---

## Why it matters

A merge tag lets you put a value in a message when Formwright processes a submission. You can add a tag for a support desk or event name. The filter receives a map of tag names to plain-text values, the submission context and the output mode. Formwright handles escaping for the output mode.

## Step by step

1. Save the following as `wp-content/mu-plugins/fw-practice-merge-tags.php`. Use your effective form ID. Use a key without braces in the PHP array, and add braces when you write the tag in a template.

   ```php
   <?php
   /**
    * Plugin Name: Formwright practice merge tag
    */

   defined( 'ABSPATH' ) || exit;

   add_filter( 'formwright_merge_tags', static function ( $tags, $context, $mode ) {
       if ( '886845bb-e83f-42dc-bb16-382ef59858cd' === $context->form->form_id && 'html' === $mode ) {
           $tags['practice:desk'] = 'Research & Events';
       }

       return $tags;
   }, 10, 3 );
   ```

2. Edit the developer practice page. Select the **Form** block and set **After submitting** to **Show the confirmation message**. Choose **Preview confirmation** from the Form block toolbar and change the paragraph to `Thanks for contacting {practice:desk}.` Save the page.
3. Send a fresh practice submission and verify that the confirmation says **Thanks for contacting Research & Events.**

<img src="/assets/img/screenshots/learn/w6-dev-merge.webp" width="646" height="101" loading="lazy" alt="The published form displays Thanks for contacting Research &amp; Events after submitting">

## Try it yourself

Change the PHP value to `Classes & Workshops` and submit again with fresh practice values. The confirmation should update without any change to the paragraph. Restore the previous confirmation paragraph and remove the practice PHP file when finished.

## Check your understanding

<details>
<summary>Where do the braces go?</summary>
<p>The template uses <code>{practice:desk}</code>. The PHP array uses <code>practice:desk</code>.</p>
</details>

<details>
<summary>Why pass the ampersand as a plain character?</summary>
<p>Formwright escapes values when inserting them into HTML and handles escaping for other modes too. Pass plain text to let the engine apply the correct escaping.</p>
</details>

<details>
<summary>Does this filter apply to notification recipient fields?</summary>
<p>Recipient fields have their own rules. They resolve field tags for email fields on the form and skip <code>formwright_merge_tags</code>.</p>
</details>

## Going further

Read the [merge tag filter](/docs/hooks/#formwright_merge_tags) and the list of output modes in the [merge tag API](/docs/classes/Formwright-Merge-Tags).
