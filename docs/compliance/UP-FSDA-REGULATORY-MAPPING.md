# UP FSDA disclosure mapping

Research cut-off 28 December 2026. This is a software mapping, not legal advice, inspection clearance or certification.

## Evidence and scope

- **A — UNVERIFIED**. The original signed UP FSDA direction dated 1 October 2026 could not be retrieved from an authoritative public source. No clause number, order identifier, effective date, exemption or penalty is asserted. Searches of UP government and FSDA publications and later reporting did not authenticate a subsequent amendment, stay or clarification. This does not establish that none exists.
- **B — verified government communication**. [UP Information and Public Relations Department, press note dated 24 November 2026, page 2](https://information.up.gov.in/admin/UploadDocument/OtherPress/compressed_3c9436ef-2fba-4503-9d72-81340ec9eba5.pdf#page=2). Locators below count sentences within the unnumbered paragraph beginning “आयुक्त, खाद्य सुरक्षा एवं औषधि प्रशासन की ओर से 01 अक्टूबर, 2026”. The preceding paragraph describes limited patient choice. These locators are editorial references, not clause numbers. This publication summarizes the direction. The inspection campaign dates are not a software deadline.
- **C — product practice**. No authenticated clause. Configurable controls are operational aids only.

Every row below has **UNVERIFIED** legal status under A. “Reported” means B explicitly describes the measure. Obtain a certified copy and current district instructions from the Drug Inspector before relying on this matrix. The reference to DPCO 2013 in B does not independently verify the text or applicability of a DPCO clause.

| Requirement | Source locator | Scope described | v1.0.1 and gap | v1.1 candidate implementation | Verification and question |
|---|---|---|---|---|---|
| Prominent premises price list | B sentence 1 | Retailers and dealers | Catalogue only | Printable approved list and PDF | Reported. Confirm manufacturer/importer list format and physical display. The generated list cannot establish equivalence. |
| Public website, pharmacy name, address, licence number and holder | B sentence 2 | All pharmacies in the communication | Owner and historic licence name might coincide | Separate reviewed licence holder, visibility controls and licence page | Reported. Confirm identity per licence, permitted redactions and address format. |
| Appointed pharmacist name, registration and photograph | B sentence 3 | All | Optional visible profiles | Reuse team and visibility, flag missing photo or registration | Reported. Confirm current appointments, consent and retention. |
| Weekly stock details | B sentence 3 | All | Live availability only | Reviewed weekly snapshots, correction through new versions | Reported. Confirm quantities, cut-off, exclusions, units and historic access. Quantity and history default off. |
| Regular updates and counter URL | B sentence 4 | All | Website QR only | Publication dates, configurable reminder and counter poster | Reported. Confirm update and display evidence with inspector. |
| Access through app or QR | B sentence 5 | All | Two QR options | Website, catalogue, weekly stock and price list destinations | Reported. Confirm on-site placement. |
| PTR and PTC disclosure | B sentence 6 and preceding limited-choice paragraph | Hospital premises or inpatient service where practical alternatives are constrained | Internal cost and MRP are insufficient | Explicit PTR and PTC fields, opt-in hospital publication only | Reported for that subset. Hospital selection alone cannot establish scope. Confirm actual prices, tax, unit, device coverage and alternatives. Retail mode does not publish these fields. |
| MRP, brand, manufacturer, generic, dated PDF | C | Optional | Catalogue metadata | Searchable versioned price list | UNVERIFIED as prescribed website format. Confirm columns and currency basis. |
| Follow-up, audit, reminders, correction process | C | Optional for either type | Generic activity only | Private documents, actor logs, draft review, replacement snapshots | UNVERIFIED as legal requirements. Confirm retention and admissibility. |

## Implementation plan

Keep the original schema definition frozen. Migrate nullable values and separate private records, add authenticated management, then extend Classic and QR. Verify both migration paths, publication boundaries, downloads and installer regression before packaging. Revisit this table against the original circular and later binding instruments before assigning any mandatory status.
