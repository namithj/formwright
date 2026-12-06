---
title: Search and export entries
module: 04-entries
level: Intermediate
minutes: 8
objectives: ["Find submissions by form, value and date.", "Download the same view as CSV or JSON."]
prerequisites: ["/learn/04-entries/entries-screen/"]
docs: ["/docs/classes/Formwright-Entries-Export"]
since: 1.1.0
---

## Step by step

1. Send two test submissions from a practice form. Include the word **appointment** in both messages and submit a third message with different text.
2. Open **Forms → Entries**. Select the form, choose a month in **All dates** or set **From** and **To**, and type **appointment** in the search box. Click **Search entries** and check that only the two matching submissions appear. The date filters use the site’s time zone.
3. Click the **Date** column to choose the order. Copy the URL and open it in a second tab to confirm that the same filters and sort return.
4. Select **Export CSV**. Open the download and count two data rows. Repeat with **Export JSON** and compare the entries. Each download includes every match across all pages of the filtered view.

<img src="/assets/img/screenshots/learn/entries-filter-and-export.webp" width="1078" height="377" alt="The Entries screen shows two Library Contact submissions matching appointment, with the CSV and JSON export buttons above the table." loading="lazy">

## Try it yourself

Select the two rows and use **Bulk actions → Star → Apply**. Open the **Starred** view and export it. Review which status and search filters are still active before sharing a download.
