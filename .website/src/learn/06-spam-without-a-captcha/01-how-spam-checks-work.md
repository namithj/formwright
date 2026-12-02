---
title: How the four checks work
module: 06-spam-without-a-captcha
level: Intermediate
minutes: 9
objectives: ["Explain the hidden trap, timing check, signed form token and submission limit.", "Find the related controls in the Spam settings.", "Compare a fast test submission with a clean one."]
prerequisites: ["/learn/04-entries/entries-after-form-changes/", "/learn/05-email/default-notification/"]
docs: ["/docs/classes/Formwright-Spam-Guard#method_check", "/docs/classes/Formwright-Throttle#method_allow_form"]
since: 1.0.0
---

## Why it matters

Formwright checks submissions in the background, so visitors can complete the form without a CAPTCHA. It can flag suspicious submissions as spam or slow repeated requests. A normal visit and a submission that Formwright flags as spam can show the same confirmation.

## Step by step

1. Open **Forms → Settings → Spam** on a test site. **Hidden trap field** adds an invisible field. Formwright treats a submission as spam if that field contains a value.
2. Find **Fastest plausible submission (seconds)**. It defaults to `3`. If a form is sent sooner, Formwright can flag it as spam. A value of `0` disables this timing check.
3. Formwright also checks the signed token that identifies the form. **Require JavaScript proof** adds a check for the time marker produced by the browser script on background submissions. The normal page reload path can use a signed render time.
4. Find **Submissions per minute, per form and visitor**. It defaults to `5`. Once the limit is reached, later attempts in that minute get a wait-and-retry message.
5. On your test site with entry storage enabled, note the current values of **Fastest plausible submission (seconds)** and **What to do with spam**. Set the time to `20`, choose **Keep it in the Spam list**, and select **Save Changes**.
6. Prepare your sample details. If the per-form limit is low, wait for a fresh minute before each attempt. Open a published practice **Contact form** and submit in less than 20 seconds using **Course Too Fast** in **Name**. Find the entry in **Forms → Entries → Spam**.
7. Keep the same spam settings. Open a fresh copy of the form, enter a distinct sample, and wait at least 20 seconds after the page loads before submitting. Find the clean entry under **All**. Restore your original time and spam handling settings, then select **Save Changes**.

<img src="/assets/img/screenshots/learn/spam-checks-settings.webp" width="1008" height="408" alt="The Spam settings with Hidden trap field and Require JavaScript proof enabled, plus a field for the minimum submission time." loading="lazy">

## Try it yourself

On your test site, repeat the comparison using the temporary settings above. Note where each entry appears and what confirmation each visitor sees. Restore both settings when you finish.

## Check your understanding

<details>
<summary>What can happen when the hidden trap field is filled?</summary>
<p>Formwright can flag the submission as spam.</p>
</details>

<details>
<summary>Which setting determines the minimum time that should pass before submitting?</summary>
<p>Fastest plausible submission (seconds).</p>
</details>

<details>
<summary>What can a visitor see if Formwright flags a submission as spam?</summary>
<p>The form can show its usual confirmation. If the site keeps spam, an administrator can find the result under Forms → Entries → Spam.</p>
</details>

## Going further

The [spam check filter](/docs/hooks/#formwright_spam_check) lets developers inspect submissions that passed the built-in spam checks.
