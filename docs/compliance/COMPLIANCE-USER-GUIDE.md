# Compliance workspace

Sign in as the pharmacy administrator and open **Compliance dashboard** at `/admin/compliance`. Each installation holds one pharmacy. Checklist results describe recorded data, never government approval.

## Set up disclosure controls

1. In **Type & settings**, choose Retail Pharmacy or Hospital Pharmacy after checking the actual operating context. New installs and upgrades start without an assigned type. Selecting a type does not create a second pharmacy or erase prices.
2. Select whether to display the type. Choose stock and price visibility separately. Public lists require both an enabled setting and a published edition. A blank stock reminder interval disables the dashboard reminder. Enter 7 for a weekly reminder if appropriate. The counter starts from actual publication, not draft creation. This is a dashboard prompt, not scheduled email or automatic publishing.
3. In **Profile & disclosures**, check address and contact visibility, then open the original edit forms for changes. Record the actual holder for each licence and explicitly choose whether to publish it. The licence record itself must also be visible. An internal licence name carried forward from setup may be the owner’s name. It is never substituted for a reviewed holder.
4. Under **Pharmacists**, check appointment details, registration, validity and photo. Obtain appropriate permission before making personal details visible. Review the anonymous pages after saving.

The profile count covers name, street, district, state, PIN, phone and email. Licence alerts include expired licences and dates within 60 days. An incomplete status can reflect an intentional exclusion. Pending verification means review is needed, not a violation. Not applicable describes retail mode’s hospital-price control. Hospital scope remains legally unverified.

## Weekly stock

Use **Weekly stock** to review active, visible medicines. Search limits the displayed rows. Select or exclude matching rows without changing the others. Auto calculates available units from batches expiring strictly after today using the pharmacy timezone. Out of Stock means no such units remain. Not Listed shows the medicine name and status without units. Not Available for Public Disclosure omits the entire row from this edition. Hide the medicine in Medicines to remove it from the live catalogue and older public lists too.

Choose **Create draft & preview**. Check each row and its capture time. A preview is private. To publish, enable the public page in Settings, open the draft in Edition history and confirm **Publish edition**. Publication is timestamped by the server. To correct a mistake, create and publish a replacement. A superseded draft cannot replace a newer live edition. Retain the original record and record the correction through the new edition. Drafts do not auto-refresh. Recreate a draft if the source values have changed.

## Pricing and price list

Enter amounts in INR per pack in **PTR & PTC**. Use at most two fractional digits, up to 999999.99. A blank value means unknown. Zero is an explicit amount.

| Field | How it is used |
|---|---|
| MRP | Medicine maximum retail price. Can appear on the live catalogue through Website settings. Batch MRP remains separate. |
| PTR | Price to retailer, entered independently. Hospital column only when opted in. |
| PTC | Price to consumer, entered independently. Hospital column only when opted in. |
| Purchase cost | Internal price paid for a batch. Never copied into a disclosure field. |

Confirm pack units, taxes, applicability and actual amounts with the pharmacy. In **Type & settings**, select approved columns before opening **Public price list**. Rows missing an approved amount are initially unchecked. Correct or exclude them. Preview and publish as above. Changes to master prices alone do not rewrite an edition. Changes to pharmacy type or approved columns withdraw the live price edition until a new review. Selecting retail clears hospital publication flags, retaining the internal values.

## Inspection and records

Use **Inspection reports** for a trusted PDF report, notice or correspondence. Record the actual date, notes and follow-up. Expand the entry to download privately, edit follow-up and see related events. Use **Compliance history** to find events by action or record. Each entry includes the administrator ID, server time and applicable changes. The interface offers no audit edit or delete action.

Before deployment consult the regulatory mapping and privacy guide. Do not import inspection documents as ordinary media or use the private archive as a public file store.
