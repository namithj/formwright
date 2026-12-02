---
title: Forms in templates, template parts, synced patterns and widget areas
module: 03-confirmation-and-layout
level: Beginner
minutes: 12
objectives: ["Choose where a form belongs based on where visitors should see it.", "Add and test a form in a shared footer on a practice site.", "Identify the editors for templates, synced patterns and block widgets."]
prerequisites: ["/learn/03-confirmation-and-layout/six-patterns/"]
docs: ["/docs/classes/Formwright-Source-Ref", "/docs/classes/Formwright-Source-Edges"]
since: 1.0.0
---

## Why it matters

A shared location means one edit can affect several pages. A footer signup can belong in a template part used throughout the site. A form meant for two specific pages can belong in a synced pattern that you insert on those pages.

## Step by step

1. Use a practice site with the Twenty Twenty-Five block theme. Open **Appearance → Editor → Patterns**. Under **Template parts**, choose the **Footer** category, then open the template part named **Footer** in the editor.
2. In the Footer editor, use **Patterns → Forms** in the inserter to add **Newsletter signup**. If your practice footer already has that form, select it and review its fields instead.
3. If you added or changed the form, click **Save** and confirm the change to the Footer if WordPress asks. Open two published pages that use that footer. On each page, check that the signup fields and button are visible.
4. Send a test signup on one page using a sample email address and the consent checkbox. Look for the confirmation.
5. For other locations, choose the editor that controls where the form appears.

   <table>
   <caption>Where to insert a form in WordPress</caption>
   <thead>
   <tr><th scope="col">Location</th><th scope="col">Where you place the Form block</th></tr>
   </thead>
   <tbody>
   <tr><th scope="row">Template</th><td>In a block theme, open <strong>Appearance → Editor → Templates</strong> and edit the template used by the pages you want to reach.</td></tr>
   <tr><th scope="row">Template part</th><td>In the Site Editor, edit a part such as <strong>Footer</strong>. The form appears on pages whose templates use that part.</td></tr>
   <tr><th scope="row">Synced pattern</th><td>In the block editor, select a Form, open its <strong>Options</strong> menu and choose <strong>Create pattern</strong>. Enter a name, leave <strong>Synced</strong> enabled and click <strong>Add</strong>. Insert that pattern on the pages where you want it.</td></tr>
   <tr><th scope="row">Block widget area</th><td>In a theme with block widget areas, open <strong>Appearance → Widgets</strong>. Close the <strong>Welcome to block Widgets</strong> guide if it appears. Add a Form block to an active area such as a sidebar, then choose <strong>Update</strong>.</td></tr>
   </tbody>
   </table>

<img src="/assets/img/screenshots/learn/layout-footer.webp" width="1280" height="900" alt="The Site Editor displaying the Footer template part with the Stay in the loop newsletter form." loading="lazy">

## Try it yourself

Create a synced pattern from a Form on a practice page. Insert the pattern on a second practice page, then edit its submit button text in the pattern. Confirm the new text appears in both places.

## Check your understanding

<details>
<summary>Where would you add a signup that should appear in every template that uses the same footer?</summary>
<p>Add the form to the shared Footer template part.</p>
</details>

<details>
<summary>Where would you look for a block widget area on a site that has one?</summary>
<p>Open Appearance, then Widgets. The available areas depend on the active theme.</p>
</details>

## Going further

[Review the six starting patterns](/learn/03-confirmation-and-layout/six-patterns/) before choosing a form for a shared location.
