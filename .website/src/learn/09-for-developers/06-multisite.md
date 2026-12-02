---
title: Work with Formwright on multisite
module: 09-for-developers
level: Advanced
minutes: 12
objectives: ["Verify that two sites keep their entries separate after network activation.", "Use the subsite's dashboard or REST URL when reading its entries."]
prerequisites: ["/learn/09-for-developers/entries-rest-api/"]
docs: ["/docs/classes/Formwright-Activator#method_activate", "/docs/classes/Formwright-Activator#method_initialize_site", "/docs/classes/Formwright-Database#method_table"]
since: 1.0.0
---

## Why it matters

You can network-activate Formwright or activate it on individual sites. Network activation enables the plugin on every site in the network. Each site keeps its own settings and entries. On an existing site, Formwright installs its tables on the first request after network activation. A site created while Formwright is network-active gets its tables during site creation.

## Step by step

1. Start with a disposable WordPress multisite network where you are a Super Admin. Create an existing test site named **Practice East** under **My Sites → Network Admin → Sites** and choose **Add Site**.
2. Install Formwright from the network's **Plugins** screen and choose **Network Activate**. Create another site named **Practice West** using **Add Site** on the **Sites** screen. Use synthetic site administrator emails and keep mail disabled in the test environment.
   <img src="/assets/img/screenshots/learn/w6-dev-network.webp" width="998" height="443" loading="lazy" alt="Network Admin Sites lists the main site and the practice-east and practice-west subsites">

   In a local SQLite test with Formwright 1.0.2, the database logged a missing-table warning during site creation. The site and its Formwright tables were available afterward. If you see this warning in your test, verify that the site appears in **Sites** and can save an entry.

3. Open the dashboard of **Practice East** from **My Sites**. Publish a page with a Form block, set **Form title** to `Practice East`, disable **Email the site default recipient** and set **Store entries** to **Always**. Leave **More notifications** empty. Submit the form with the name `East Example`.
4. Repeat on **Practice West**, using `Practice West` as the form title and `West Example` as the name. On each site's own dashboard, go to **Forms → Entries** and check that it lists its own form and test submission.
5. If you use the REST API, start from the **Entries** screen for the site you want to read. For a subdirectory network the site path is part of the URL. For a subdomain network use the site's host. The site's current user and capability check govern the request.

## Try it yourself

Use the [Entries REST exercise](/learn/09-for-developers/entries-rest-api/) on each site's **Entries** screen. Compare the form titles in the results. Entry IDs can repeat across sites because each site has its own tables, so retain the site ID or site URL alongside the entry ID in a tool that works across the network.

## Check your understanding

<details>
<summary>Where do you look for a submission from Practice West?</summary>
<p>Open the Practice West dashboard and choose <strong>Forms → Entries</strong>. The list and REST routes use that site's data.</p>
</details>

<details>
<summary>When do existing sites get their tables after network activation?</summary>
<p>Each site installs its tables on its first request after activation. Sites created while Formwright is network-active are set up during site creation.</p>
</details>

## Going further

See how Formwright picks a [table name for the current site](/docs/classes/Formwright-Database#method_table).
