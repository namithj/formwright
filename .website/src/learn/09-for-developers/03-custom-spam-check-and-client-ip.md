---
title: Add a spam rule and handle a trusted proxy
module: 09-for-developers
level: Advanced
minutes: 16
objectives: ["Add a final spam check for one form and confirm its result in Entries.", "Accept a validated client address only from a trusted reverse proxy."]
prerequisites: ["/learn/09-for-developers/validate-a-field/"]
docs: ["/docs/hooks/#formwright_spam_check", "/docs/hooks/#formwright_client_ip", "/docs/classes/Formwright-Client-Ip#method_address"]
since: 1.0.2
---

## Why it matters

A final spam check can apply a rule specific to one form. Formwright calls it after the built-in spam checks pass and when **Spam protection** is **On** for the form. Separately, rate limiting and duplicate detection use Formwright's client key. If your reverse proxy passes its own address as `REMOTE_ADDR`, visitors can share a limit. A trusted proxy can provide the original client address.

## Step by step

1. On the disposable developer practice site, keep **Store entries** on **Always** and **Spam protection** set to **On** in the Form block's **Submission** panel. In **Forms → Settings → Spam**, set **What to do with spam** to **Keep it in the Spam list**. Save the settings.
2. Save the following as `wp-content/mu-plugins/fw-practice-spam.php`, substituting your effective form ID. This exercise uses one reserved practice answer for the `reference` field.

   ```php
   <?php
   /**
    * Plugin Name: Formwright practice spam rule
    */

   defined( 'ABSPATH' ) || exit;

   add_filter( 'formwright_spam_check', static function ( $verdict, $context ) {
       if ( false !== $verdict || '886845bb-e83f-42dc-bb16-382ef59858cd' !== $context->form->form_id ) {
           return $verdict;
       }

       if ( 'LECTURE-SPAM' === ( $context->values['reference'] ?? '' ) ) {
           return 'practice_reference';
       }

       return $verdict;
   }, 10, 2 );
   ```

3. Fill the published form as `Spam Example` and enter `LECTURE-SPAM` in both code fields. Reload the page and repeat as `Clean Example` with `PRACTICE-CLEAN` in both code fields. Use synthetic data for the other answers. After opening the form each time, wait longer than the site’s **Fastest plausible submission (seconds)** setting before submitting. The default is 3 seconds. If you reach the per-form limit, wait a minute before trying again. Both submissions receive the normal confirmation. In **Forms → Entries**, open the **Spam Example** row in **Spam** and the **Clean Example** row in **All**. Check the **Reference code** in each entry. Remove the spam rule file after the exercise.
   <img src="/assets/img/screenshots/learn/w6-dev-spam.webp" width="998" height="284" loading="lazy" alt="The Entries screen with the Spam view selected and the LECTURE-SPAM practice submission listed">

4. Use the next example when your reverse proxy overwrites a dedicated client IP header on every request, and you know the exact proxy addresses that can reach WordPress. Keep the origin restricted to your proxies. Replace the documentation-only proxy address below and have your proxy write a single client IP into the `X-Formwright-Client-IP` header. If your web server already restores the correct `REMOTE_ADDR`, the default works.
5. Save this PHP file as `wp-content/mu-plugins/fw-practice-client-ip.php`. The callback preserves the supplied address for any peer outside the allowlist or when the header fails validation.

   ```php
   <?php
   /**
    * Plugin Name: Formwright trusted proxy client address
    */

   defined( 'ABSPATH' ) || exit;

   add_filter( 'formwright_client_ip', static function ( $address ) {
       $trusted_proxies = [ '192.0.2.10' ];
       $peer = $_SERVER['REMOTE_ADDR'] ?? '';
       if ( ! in_array( $peer, $trusted_proxies, true ) ) {
           return $address;
       }

       $header = $_SERVER['HTTP_X_FORMWRIGHT_CLIENT_IP'] ?? '';
       $client = is_string( $header ) ? trim( wp_unslash( $header ) ) : '';
       return false !== filter_var( $client, FILTER_VALIDATE_IP ) ? $client : $address;
   } );
   ```

## Try it yourself

Use the example unchanged on a disposable site to simulate a trusted peer with WP-CLI. From the WordPress directory, run the following. The output should be `198.51.100.20`.

```sh
wp eval '$_SERVER["REMOTE_ADDR"] = "192.0.2.10"; $_SERVER["HTTP_X_FORMWRIGHT_CLIENT_IP"] = "198.51.100.20"; echo \Formwright\Client_Ip::address(), PHP_EOL;'
```

Repeat with a peer address of `192.0.2.11` and verify it returns that peer address. Repeat with the trusted peer and an invalid header value. It should retain the trusted peer address. Remove the exercise file when finished.

## Check your understanding

<details>
<summary>What does the spam filter return for a clean submission?</summary>
<p>Return the incoming verdict unchanged. Formwright starts the filter with <code>false</code>. A callback can return <code>true</code> or a reason string to flag spam.</p>
</details>

<details>
<summary>Why check the peer before reading the header?</summary>
<p>A request header is trustworthy only when the connecting proxy is trusted and overwrites the header on every request. This keeps client identity tied to your infrastructure.</p>
</details>

## Going further

Review how Formwright normalises addresses before deriving the [client key](/docs/classes/Formwright-Client-Ip#method_client_key).
