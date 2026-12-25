---
title: Find every form on your site
module: 03-confirmation-and-layout
level: Beginner
minutes: 9
objectives: ["See each form, where it lives and who gets its email.", "Narrow the list with views, the location filter and search."]
prerequisites: ["/learn/03-confirmation-and-layout/embed-in-elementor-or-classic/"]
docs: ["/docs/classes/Formwright-Forms-Data", "/docs/classes/Formwright-Form-Library#method_shortcode"]
since: 1.2.0
---

## Why it matters

Forms can sit in pages, templates, template parts, patterns, widgets and the library. **All forms** lists them in one place, so you can check where each one is and where its email goes.

## Step by step

1. Sign in as an administrator and open **Forms → All forms**. The columns are **Title**, **Shown in**, **Shortcode**, **Owner**, **Recipients**, **Entries**, **Last entry** and **Status**.

<img src="/assets/img/screenshots/learn/forms-all.webp" width="1280" height="868" alt="All forms lists six forms with their locations, recipients, entry counts and status. One recipient is marked Outside your domain." loading="lazy">

2. Read **Owner** and **Shown in**. **Owner** is where the Form block is saved. **Shown in** is where visitors can meet it, and says **Nowhere** if they cannot. For a library form, it names the library form itself and does not list the pages that embed it.
3. Read **Recipients**. It comes from the form’s current settings. An autoresponder to an Email field shows as **Visitor’s address**. **Outside your domain** marks an address whose domain is not your site’s domain or a subdomain of it. It is a prompt to check that the address is meant to receive these messages. On a local site such as `localhost`, ordinary addresses are all marked.
4. Look at **Shortcode**. Only library forms have one; other forms show a dash. To copy it, click in the box, select all the text and copy it.
5. Read **Entries** and **Last entry**. They count new and read entries, not Spam or Trash. Select a number to open those entries. Select the **Entries** or **Last entry** heading to sort.
6. Use the views above the table. **All** leaves out deleted forms. **Live** forms can be shown to visitors. **Not live** forms cannot, for example when their page is a draft. **Deleted** forms are no longer in their source; their recipients show as **Unknown**.
7. In **All locations**, choose **Posts and pages**, **Templates**, **Template parts**, **Patterns** or **Widgets**, then select **Filter**. Library forms are included under **Posts and pages**.
8. Type part of a title in the box and select **Search forms**. The search looks at titles only.
9. Point at a form’s title to see **Edit** and **View entries**. **Edit** opens the place where the form is saved, if you may edit it.

**Add form** creates a library form. **Manage library forms (trash, restore)**, below the table, opens the list where you can trash or restore library forms.

## Try it yourself

On a practice site, publish a page with the **Contact form** pattern. Find it in **All forms**. Switch the page to draft, reload the list and look for the form under **Not live**. Publish the page again.

## Check your understanding

<details>
<summary>Which forms have a shortcode?</summary>
<p>Library forms. A form written straight into a page or template has none.</p>
</details>

<details>
<summary>Does Outside your domain mean an email failed?</summary>
<p>No. It only says the address uses a different domain from your site. To check sending, see <a href="/learn/05-email/check-that-email-arrives/">Check that your email arrives</a>.</p>
</details>

## Going further

[Reuse one library form on several pages](/learn/03-confirmation-and-layout/reuse-a-library-form/).
