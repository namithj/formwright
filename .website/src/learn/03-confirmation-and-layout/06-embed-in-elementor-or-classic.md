---
title: Embed in Elementor or the Classic Editor
module: 03-confirmation-and-layout
level: Beginner
minutes: 10
objectives: ["Copy the shortcode from the library.", "Embed the same form in Elementor and the Classic Editor."]
prerequisites: ["/learn/03-confirmation-and-layout/reuse-a-library-form/"]
docs: ["/docs/classes/Formwright-Form-Library#method_shortcode"]
since: 1.1.0
---

## Copy your shortcode

Go to **Forms → All forms** and find **Library Contact**. Click in its box in the **Shortcode** column, select all the text and copy it. Your copy will look like `[formwright id="123"]`, with the ID of your form in place of `123`.

<img src="/assets/img/screenshots/learn/forms-library.webp" width="1262" height="464" alt="The All forms table. Library Contact and Workshop enquiries each have a box in the Shortcode column." loading="lazy">

## Classic Editor example

1. With the Classic Editor active, create a page named **Classic Contact**.
2. Paste your shortcode on its own line in the editor and publish the page. The example shows the **Code** tab.
3. Open the page signed out. Submit a test message with **Classic Contact** in the message text.

<img src="/assets/img/screenshots/learn/classic-shortcode.webp" width="778" height="638" alt="The Classic Editor’s Code tab contains the Library Contact shortcode on its own line." loading="lazy">

## Elementor example

1. Create a page named **Elementor Contact** and choose **Edit with Elementor**.
2. Add Elementor's **Shortcode** widget. Paste the same shortcode into the widget and apply the change.
3. Check that the form appears in the editor preview. Publish, then open the page signed out and submit a test message with **Elementor Contact** in the message text.

<img src="/assets/img/screenshots/learn/elementor-shortcode.webp" width="1280" height="900" alt="The Elementor Shortcode widget contains the Library Contact shortcode and the form appears in the page preview." loading="lazy">

## Try it yourself

Find both messages under **Forms → Entries** filtered to **Library Contact**. Repeat with JavaScript disabled. If the site uses a page cache, warm the two pages while logged out and submit from a cached copy. Temporarily make **Library Contact** private and purge the page cache. Both pages should stop showing the form to signed-out visitors.

## Compatibility

Tested with Formwright 1.1.0 on WordPress 7.1.5, using Classic Editor 1.7.0 and Elementor 4.4.2. Both pages accepted submissions with JavaScript enabled and disabled. The Elementor preview showed the library form, and the signed-out cached page omitted the private form.

Going back to Formwright 1.0.3 keeps the library posts in the database. The older plugin ignores the library posts, shows no output for the Form Reference block and displays the shortcode as text.
