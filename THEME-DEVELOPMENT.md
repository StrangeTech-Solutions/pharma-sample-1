# Theme contract v1

Create resources/views/themes/IDENTIFIER/site.blade.php. Use a lowercase identifier, add a trusted entry with title and integer version 1 in config/themes.php and select it under Website theme. The controller falls back to classic when a view is missing or incompatible. Themes are executable server code. Install reviewed code only.

Site::show supplies page, article, pages, title, base, site, seo, profile, team, licences, categories, items and medicine. Items is a paginator of published medicines. Medicine is null except on detail. Team and licences are filtered for visibility. Extend layout and provide meta and content sections. Classic includes a hero partial also used during installation.

Preserve / as the pharmacy homepage, /pharmacy as a redirect to /, /medicines?q=&category_id=, /medicines/{id}/{slug}, /pharmacists, /about, /contact, /privacy, /terms, /disclaimer and /{slug}. The controller owns sitemap.xml, robots.txt and /asset/{table}/{id}/{field}. Use escaped Blade expressions. Never serialize entire models, link private documents or query batches directly. Respect show_owner, show_address, show_contact, availability and prices. Use stock() only as a boolean. Display prescription class, freshness and the catalogue disclaimer. Test hidden records, missing assets, narrow screens, keyboard navigation and fallback rendering.
