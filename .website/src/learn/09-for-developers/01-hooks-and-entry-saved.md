---
title: Use hooks and react to a saved entry
module: 09-for-developers
level: Advanced
minutes: 14
objectives: ["Choose a hook for the point in the submission you need.", "Register an action for one form and verify it against a saved entry."]
prerequisites: ["/learn/04-entries/entries-screen/", "/learn/02-fields/field-settings/"]
docs: ["/docs/hooks/", "/docs/hooks/#formwright_entry_saved", "/docs/hooks/#formwright_submission_complete", "/docs/classes/Formwright-Submission-Context"]
since: 1.0.2
---

## Why it matters

An action lets you run code at a particular point in a submission. A filter receives a value and returns the value Formwright should use. Use the hooks reference to check which arguments a callback gets and when it runs. Set the number of arguments your callback uses when you register it.

`formwright_entry_saved` runs after Formwright stores a clean entry and before it attempts notifications. It receives the entry ID and a `Submission_Context`. Use `formwright_submission_complete` if you also need clean submissions from forms that have storage disabled. That action receives the context and the result after the notification step and confirmation are complete.

## Step by step

1. Use a disposable WordPress site with Formwright and WP-CLI. Publish a page with a single Form block in ordinary page content. Give the block the **Form title** `Developer practice`. Under **Notifications**, turn off **Email the site default recipient** and leave **More notifications** empty. Under **Submission**, set **Store entries** to **Always**. Use synthetic names, addresses at `example.com` and messages.
2. Open the published form and inspect the `<form>` element in your browser developer tools. Copy the `formId` value from its `data-wp-context` attribute. This is the effective form ID Formwright passes as `$context->form->form_id`.
3. Create `wp-content/mu-plugins` if needed. From your test site's WordPress directory, save the following as `wp-content/mu-plugins/fw-practice-saved.php`. Replace the sample UUID with the ID you copied. WordPress loads PHP files in this directory automatically.

   ```php
   <?php
   /**
    * Plugin Name: Formwright practice saved entry
    */

   defined( 'ABSPATH' ) || exit;

   add_action( 'formwright_entry_saved', static function ( $entry_id, $context ) {
       if ( '886845bb-e83f-42dc-bb16-382ef59858cd' !== $context->form->form_id ) {
           return;
       }

       update_option( 'fw_practice_last_entry_id', (int) $entry_id, false );
   }, 10, 2 );
   ```

4. Send a practice submission. Open **Forms → Entries**, select the newest practice entry and find its ID in the **Entry #** heading. Run `wp option get fw_practice_last_entry_id` from the test site's WordPress directory and compare the IDs. The option should hold the saved entry's ID.

   <img src="/assets/img/screenshots/learn/w6-dev-saved.webp" width="998" height="350" loading="lazy" alt="Developer practice submission details with Entry number 8 at the top of the screen">

## Try it yourself

Before removing the file, set **Store entries** to **Never**, save the page and submit different practice values. You should get a confirmation and the option should keep its previous value. Set **Store entries** back to **Always**. Remove the PHP file when finished and run `wp option delete fw_practice_last_entry_id` to clear the test option. Keep the practice page for the next exercises.

## Check your understanding

<details>
<summary>Which arguments does the saved-entry action pass?</summary>
<p>It passes the stored entry ID followed by the submission context. The context includes the form schema and collected field values.</p>
</details>

<details>
<summary>What happens to the action when Formwright marks the submission as spam?</summary>
<p><code>formwright_entry_saved</code> is skipped even when Formwright stores the spam entry. <code>formwright_submission_complete</code> is also skipped for spam.</p>
</details>

<details>
<summary>Why keep the example callback short?</summary>
<p>It runs during the submission request. If you add an operation that can throw, handle its errors inside your callback so the rest of the request can finish.</p>
</details>

## Going further

Look up other filters and their arguments in the [hooks reference](/docs/hooks/). Next, [add a server-side validation rule](/learn/09-for-developers/validate-a-field/).
