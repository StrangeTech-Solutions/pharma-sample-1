# Data model

The installer creates one users record and one row each in profile, website, system, seo and theme. The administrator has ID 1. Licence snapshots and account events appear under activity. Pharmacists, licences, pages and media have independent records. Media is a private image library. Public photos are uploaded directly on their respective forms.

Categories → medicines → batches → transactions use restrictive foreign keys. Batch numbers are unique per medicine. Prices are decimal(8,2) with an accepted range of 0 through 999999.99. Forms and CSV imports reject extra fractional digits, including trailing zeros. Initial receipts and subsequent changes are transactional. Adjustments lock the batch, validate the resulting balance, append a transaction and update the medicine timestamp. Batches are immutable apart from stock adjustments. Enter corrections with reasons. Deactivate medicines with history instead of deleting them.

Availability sums remaining units with expiry strictly after today's local date. A batch is unavailable on its stated expiry date. Expired units can be removed from book stock. Publication also requires active and visible flags. Low stock means a positive total at or below the configured threshold.

## CSV

Export the desired module first. Keep the header and column order, then add new rows only. Use UTF-8 comma-separated files under 2 MB, YYYY-MM-DD dates, decimal points, 1 or 0 for flags and local numeric IDs for relationships. Create categories and medicines first. Use exact prescription labels from the medicine form. Images are excluded. Batches accept an optional final available column and record differences as a separate adjustment. Imports append records in one transaction. Reimporting medicine exports can duplicate records. Spreadsheet formula prefixes are escaped with an apostrophe on export.

SchemaV1 captures the original table specification. Future schema changes require new migrations. Application backups depend on matching table structures.
