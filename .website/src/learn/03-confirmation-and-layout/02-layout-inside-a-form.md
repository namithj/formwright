---
title: Layout inside a form
module: 03-confirmation-and-layout
level: Beginner
minutes: 10
objectives: ["Use List View to tell which blocks are inside a form.", "Add and position a group of instructions inside a form.", "Check how form layout reads on a narrow screen."]
prerequisites: ["/learn/03-confirmation-and-layout/submit-and-confirmation/"]
docs: ["/docs/classes/Formwright-Form-Renderer", "/docs/hooks/#formwright_render_form"]
since: 1.0.0
---

## Why it matters

A short heading and a sentence can explain what to enter before the first field. The Form block accepts familiar WordPress layout blocks, including Groups, Columns, Headings and Images. Use them to help visitors read the form in the order they will fill it in.

## Step by step

1. Open the contact page in the editor. Open **List View** and expand **Form**. The indented blocks belong to the form. In the **Contact form** pattern, **Get in touch** sits above the Form at the same level. **Name** and **Email** are direct children of the Form, each with **Width** set to **50%**.
2. Use the inserter inside the Form to add a **Group**. If WordPress asks for a layout, choose **Group** to stack the blocks inside it.
3. Add a **Heading** inside the Group and write **Before you send**. Add a **Paragraph** below it with one sentence, such as “Share enough detail for a reply.”
4. In List View, move the Group before the first field and check that it remains indented under **Form**. Leave the **Submit button** after the fields.
5. Save the page and open the published form. Make the browser window narrow. Read from the heading through the fields and button to check that the order still makes sense. Submit a test to make sure the form works with the added blocks.

<img src="/assets/img/screenshots/learn/layout-group.webp" width="1280" height="900" alt="The published contact page with a Before you send heading and instructions immediately above the form fields." loading="lazy">

## Try it yourself

Look at **Name** and **Email** on a narrow screen and a wide one. Note when they stack and when they sit side by side. Then add a **Columns** block inside the Form, between the instructions and the fields, and choose two equal columns. Put a short **Paragraph** in one column and an **Image** in the other. Give the image alternative text if it provides information. Check the result at both widths.

## Check your understanding

<details>
<summary>How can you tell whether the Group is inside the Form block?</summary>
<p>In List View the Group appears indented under Form. Its Heading and Paragraph appear indented one level deeper.</p>
</details>

<details>
<summary>What should you check when fields share a row?</summary>
<p>Check that both fields are legible and in the order you want on narrow and wide screens. The Contact form pattern uses each field's Width setting to make the two fields share a row when there is room.</p>
</details>

## Going further

[Review the field settings](/learn/02-fields/field-settings/) for ways to give visitors instructions next to a specific field.
