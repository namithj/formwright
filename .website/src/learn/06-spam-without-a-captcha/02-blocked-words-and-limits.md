---
title: Blocked words and submission limits
module: 06-spam-without-a-captcha
level: Intermediate
minutes: 10
objectives: ["Add a phrase to the Blocked words list and test a match.", "Test the per-form and per-visitor submission limit.", "Distinguish a spam entry from an attempt held back by the limit."]
prerequisites: ["/learn/06-spam-without-a-captcha/how-spam-checks-work/"]
docs: ["/docs/classes/Formwright-Spam-Guard", "/docs/classes/Formwright-Throttle", "/docs/hooks/#formwright_throttle_limit"]
since: 1.0.0
---

## Why it matters

The **Blocked words** list flags submitted values containing phrases you choose. A submission limit protects forms during bursts of activity. Testing the two settings separately helps you tell which one affected a submission.

## Step by step

1. On a test site with entry storage enabled, open **Forms → Settings → Spam**. Note the current values of **Blocked words**, **What to do with spam**, **Fastest plausible submission (seconds)** and **Submissions per minute, per form and visitor**. Under **What to do with spam**, choose **Keep it in the Spam list**. Add `course test offer` on its own line in **Blocked words**, then select **Save Changes**.
2. In the published practice form, wait past the minimum time and submit a sample with `About the COURSE TEST OFFER` in **Message**. In **Forms → Entries → Spam**, look for the submission. The comparison ignores case and matches the phrase inside longer text.
3. Return to **Forms → Settings → Spam**. Set **Fastest plausible submission (seconds)** to `3` and **Submissions per minute, per form and visitor** to `1`, then select **Save Changes**.
4. At the start of a fresh minute, use the same browser and form for two separate submissions with text that contains none of your blocked terms. Load the form again for each submission and wait at least three seconds after each load. Change **Subject** on the second submission. Finish both in the same minute. The first should succeed and the second should ask you to wait and try again.
5. In **Forms → Entries**, look for the first entry. The rate-limited attempt creates no entry. Restore the settings you noted, then select **Save Changes**. A per-form value of `0` turns off this particular limit. Formwright also has a separate throttle for its public routes.

<img src="/assets/img/screenshots/learn/spam-blocked-words.webp" width="1008" height="310" alt="The Spam settings show course test offer in Blocked words, above the setting to keep spam in the list." loading="lazy">

## Try it yourself

On your test site, note the current **Blocked words** and **What to do with spam** settings. Choose **Keep it in the Spam list**, add `cat` on its own line, and select **Save Changes**. If you just tested the submission limit, wait until a fresh minute starts before opening the form. Wait past the configured minimum time, then submit a fresh sample with `catalogue` in **Message**. If the wait spans another minute, submit in that fresh window. Find it in **Forms → Entries → Spam**. The match shows why specific phrases give you more control than short terms. Restore both settings and select **Save Changes**.

## Check your understanding

<details>
<summary>Does course test offer match COURSE TEST OFFER inside a longer message?</summary>
<p>Yes. Matching looks for the same text anywhere in the value and ignores letter case.</p>
</details>

<details>
<summary>What does a visitor see when the per-form submission limit stops an attempt?</summary>
<p>The form asks them to wait and try again. The attempt creates no entry.</p>
</details>

## Going further

[Compare another part of the submission process by testing field validation](/learn/02-fields/limits-and-validation/).
