---
title: Install and activate Formwright
module: 01-foundations
level: Beginner
minutes: 5
objectives: ["Install Formwright in WordPress.", "Confirm that Formwright is active."]
prerequisites: ["/learn/01-foundations/meet-formwright/"]
docs: ["/docs/classes/Formwright-Activator#method_activate"]
since: 1.0.0
---

## Why it matters

Installing adds the plugin to WordPress. Activating makes the Form block available in the editor and adds the **Forms** menu to the dashboard.

## Step by step

1. Sign in to a WordPress site where you can install plugins. Formwright needs WordPress 6.8 or newer and PHP 7.4 or newer.
2. In the dashboard, choose **Plugins → Add Plugin**. Search for **Formwright** and look for **Formwright by Smartlogix – Contact Form & Block Form Builder**. Choose **Install Now**, then **Activate**.
3. For a ZIP install, get `formwright.zip` from the [latest release](https://github.com/namithj/formwright/releases/latest). On **Plugins → Add Plugin**, choose **Upload Plugin**, select the ZIP, and choose **Install Now**. When WordPress finishes, choose **Activate Plugin**.
4. Open **Plugins → Installed Plugins**. Find the Formwright row. The **Deactivate** action and the **Forms** menu confirm that the plugin is active.

<figure>
  <img src="/assets/img/screenshots/learn/foundations-plugin-active.webp" width="1280" height="900" loading="lazy" alt="The Installed Plugins screen shows Plugin activated above the list, a Deactivate action under Formwright, and Forms in the dashboard menu.">
  <figcaption>WordPress shows a Deactivate action for an active plugin.</figcaption>
</figure>

## Try it yourself

Open **Plugins → Installed Plugins** and find the active Formwright row. If you're using the Playground demo, start with this check because Formwright is already active there.

## Check your understanding

<details>
  <summary>What still needs to happen after WordPress installs the plugin?</summary>
  <p>Activate Formwright so WordPress loads the plugin and makes its blocks available.</p>
</details>

<details>
  <summary>Which WordPress and PHP versions can run Formwright?</summary>
  <p>Use WordPress 6.8 or newer and PHP 7.4 or newer.</p>
</details>

## Going further

If you cannot install plugins on your WordPress site, ask a site administrator to activate Formwright. You can keep practising in the [Playground demo on the homepage](/).
