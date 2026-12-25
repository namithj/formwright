---
title: Read entries with the REST API
module: 09-for-developers
level: Advanced
minutes: 12
objectives: ["Request a page of entries with a WordPress session and REST nonce.", "Identify the routes and capabilities for reading, updating and deleting entries."]
prerequisites: ["/learn/09-for-developers/hooks-and-entry-saved/"]
docs: ["/docs/classes/Formwright-Rest-Entries#method_register", "/docs/classes/Formwright-Rest-Entries#method_list_entries", "/docs/hooks/#formwright_capability_map"]
since: 1.0.2
---

## Why it matters

The Entries REST routes support authorised tools that need to read or manage stored submissions. Entries can contain personal information. Keep requests within an authorised session, grant the capabilities the tool needs, and use synthetic entries while testing.

## Step by step

1. On the disposable site, submit the developer practice form and open **Forms → Entries** as a site administrator. Stay on that admin page for the exercise so the browser sends the current site's WordPress session cookie.
2. Open the browser developer tools console and run the script below. The request uses the WordPress REST nonce for the current session and prints a table of entry IDs, form titles and statuses. The example assumes WordPress serves `wp-admin/` under the public site URL.

   ```js
   (async () => {
     const nonceUrl = new URL(ajaxurl, location.href);
     nonceUrl.searchParams.set('action', 'rest-nonce');
     const nonceResponse = await fetch(nonceUrl, { credentials: 'same-origin' });
     if (!nonceResponse.ok) throw new Error(`Nonce request failed (${nonceResponse.status})`);

     const entriesUrl = new URL('../', location.href);
     entriesUrl.searchParams.set('rest_route', '/formwright/v1/entries');
     entriesUrl.searchParams.set('page', '1');
     entriesUrl.searchParams.set('per_page', '20');

     const response = await fetch(entriesUrl, {
       credentials: 'same-origin',
       headers: { 'X-WP-Nonce': (await nonceResponse.text()).trim() },
     });
     if (!response.ok) throw new Error(`Entries request failed (${response.status})`);

     const entries = await response.json();
     console.table(entries.map(({ id, form_title, status }) => ({ id, form_title, status })));
     console.log('Total entries', response.headers.get('X-WP-Total'));
     console.log('Total pages', response.headers.get('X-WP-TotalPages'));
   })();
   ```

3. Compare the table with the **All** view in **Forms → Entries**. `page` starts at 1, and `per_page` accepts 20, 50 or 100. Add a `status` query parameter for `new`, `read`, `spam` or `trash`, or filter by the effective form ID with `form`. The two total headers tell you how many results match and how many pages they fill.
   <img src="/assets/img/screenshots/learn/w6-dev-entries.webp" width="1078" height="483" loading="lazy" alt="The All view of Entries listing four submissions from Developer practice">

4. Use the route and its capability for the action your tool performs. Formwright maps these capabilities to `manage_options` by default. The paths below are relative to the WordPress REST root.

   <table>
   <caption>Capabilities required for the Entries REST API</caption>
   <thead>
   <tr><th scope="col">Method and path</th><th scope="col">Capability</th></tr>
   </thead>
   <tbody>
   <tr><th scope="row"><code>GET /formwright/v1/entries</code> or <code>GET /formwright/v1/entries/{id}</code></th><td><code>formwright_view_entries</code></td></tr>
   <tr><th scope="row"><code>GET /formwright/v1/forms</code></th><td><code>formwright_view_entries</code></td></tr>
   <tr><th scope="row"><code>GET /formwright/v1/entries/export</code></th><td><code>formwright_export_entries</code></td></tr>
   <tr><th scope="row"><code>PATCH /formwright/v1/entries/{id}</code> with <code>status</code> or <code>starred</code></th><td><code>formwright_edit_entries</code></td></tr>
   <tr><th scope="row"><code>DELETE /formwright/v1/entries/{id}</code></th><td><code>formwright_delete_entries</code></td></tr>
   </tbody>
   </table>

   Deletion here is permanent. An editor with edit permission alone receives just the changed entry's ID, status and star state from `PATCH`.

The `/formwright/v1/forms` route returns each form’s effective `form_id`, `title` and `counts` by status. From 1.2.0 it also returns `status`, `owner`, `locations`, `recipients`, `entries` and `last_entry`, the data behind **Forms → All forms**. A single entry also includes `mails` and `notes`. WordPress exposes library posts at `/wp/v2/formwright_form` to users with `edit_posts`.

## Download an export

In Formwright 1.1.0 and later, use `GET /formwright/v1/entries/export` with `format=csv` or `format=json`. The download accepts `form`, `status`, `starred`, `order`, `m` (YYYYMM), `from` and `to` (YYYY-MM-DD in the site's timezone), and `s` (a value search within the selected form). An empty status includes new and read entries, while `status=all` includes Spam and Trash. Pass `bom=true` to add a UTF-8 BOM to CSV.

CSV field headers use names in the newest matching schema's order, followed by fields from older matching snapshots. Multi-value fields use line breaks within one CSV cell. CSV prefixes values beginning with spreadsheet formula characters with an apostrophe so spreadsheets import them as text. JSON keeps field values as arrays and lists the field names in `columns`. Both formats stream in batches of 500 entries.

## Try it yourself

Change `per_page` to `50` and add `entriesUrl.searchParams.set('status', 'new');` before the entries request. Compare the results with the **Unread** view in **Forms → Entries**. In a signed-out browser window, open the site's `/?rest_route=/formwright/v1/entries` URL. An unauthenticated request gets HTTP 401. A signed-in user with a valid nonce and without the capability gets HTTP 403.

## Check your understanding

<details>
<summary>Why does this example send a nonce along with the session cookie?</summary>
<p>WordPress cookie authentication for REST requests uses a REST nonce to verify that the request came from the current session. Formwright then checks the capability for the route.</p>
</details>

<details>
<summary>How can you tell there are more pages?</summary>
<p>Compare the current page number with the <code>X-WP-TotalPages</code> response header. Use <code>X-WP-Total</code> for the number of matching entries.</p>
</details>

## Going further

Review the [capability map filter](/docs/hooks/#formwright_capability_map) before granting entry access to a custom role.
