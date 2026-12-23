# Taj Mahal online catalog — release checklist

Status: LOCAL ONLY. Do not execute server steps or push without explicit approval.
Existing production data is not the same as local data.

## Scope and safety

- Branch: feature/taj-product-filters. Review the complete source diff, including untracked new source files, before a PR. Do not include .env, credentials, customer data, generated bundles or local database exports.
- Existing ERP product IDs, prices, stock, orders, customers and sales remain authoritative. The catalog migrations add separate metadata tables and insert missing root category definitions; they do not seed or replace existing ERP products or change product category assignments.
- Feature flag: TAJ_CATALOG_ENABLED=false by default. Disabled mode retains the existing catalog behavior and hides the new catalog controls. Do not enable until staging checks pass.
- The local catalog has 97 manual attribute links across 97 of 265 visible products, derived from exact standalone Arabic words and explicit product-name descriptions (fabric, season, pattern, garment length and evening occasion). The remaining 168 need review; no active variant products exist in this local DB. Review the assignments with staff and do not copy local product metadata to production; staff must assign real options on the production catalog.
- Verify deployment topology and primary node before writes. Collection cover uploads use local storage; verify media is available consistently from all serving nodes (including failover) or defer uploaded collection images until shared/replicated storage is confirmed.

## Local verification (2026-12-19)

- Complete PHP regression suite on isolated in-memory SQLite: 231 tests, 1111 assertions, all passed. Product-editor test verifies create, update, rejection of invalid metadata, preservation/clearing of selections and unchanged stock.
- Frontend regression: 40 tests passed. Fresh production build succeeded; manifest, JS syntax and regression verifier passed for 126 chunks, including the POS catalog and sidebar. Existing Sass deprecation and bundle-size warnings remain; no build failure.
- Real local browser: Arabic/English at 320, 390, 768 and 1440 px without horizontal overflow; cotton filter and product attributes showed actual local data. Signed-in catalog management fields, collections, missing/assigned bulk tabs loaded. POS add/edit forms showed metadata controls; actual stored chiffon tag and unsaved selection changes were confirmed. No real product edit was submitted from the browser.
- Local manager mutation smoke: temporary unassigned manual collection created, renamed and deleted through authenticated admin form endpoints; verified no temporary QA collection remained. Bulk UI selected one product and option, enabled submit, then reset without assigning false metadata.
- Review dashboard: public-visibility scope, attribute-specific missing/assigned filter, registered-image filter, existing tags, product editor links and coverage indicator. Mobile checks passed at 320/390/768/1440 widths. Local media audit: 65 visible products have registered product image names, 54 have at least one corresponding local image file, 11 have missing files; 200 have no registered product image. Do not invent product photos or assume server media matches local.
- POS integration: the standalone catalog management URL remains supported, with a separate /app/store-catalog sidebar route using a derived active-admin-only capability. The same-origin embedded manager preserves forms and navigation and targets the POS product editor in the top window. Verify the deployment proxy permits same-origin framing (never cross-origin) and confirm cashier access is denied. No permission migration or database edits are required for the menu.
- Real signed-in POS smoke: verified Arabic sidebar label directly below Products, active route and all embedded tabs. Created, renamed and removed a temporary unassigned collection through the actual POS section; verified no QA collection remains. Bulk selection and reset worked, product edit navigated the top-level POS, and review coverage remained 97/265. Embedded document had no horizontal overflow at the tested viewport sizes; the existing outer POS shell had slight overflow at narrower viewport widths. No actual product was edited.
- Catalog localization: Arabic and English labels, validation, assigned attribute tags, navigation, filters, and the POS product metadata editor use the selected language. Embedded catalog checks on four viewport sizes in each language showed no internal horizontal overflow. Product names and category names remain the actual stored values; no invented translations or data updates. Save unsaved catalog changes before switching language. Fresh production-build browser smoke passed: switched English and Arabic using the POS globe, retained active bulk tab and fabric/assigned filters, verified translated sidebar and tags, switched the product edit metadata panel in both directions, and returned to Arabic with zero JavaScript errors.
- These are local checks only; repeat the relevant checks in staging and against the actual production release after approval.

## Read-only review on the current catalog

Production has newer products and media than the developer's local database. **Do not copy local product records, attribute links, or product image directories into production.** Local counts below describe only the development copy.

- The Artisan CLI command `php artisan taj:catalog-audit` calculates current visible product coverage and image health without changing any database rows or files. It works even when the catalog feature flag is disabled; if the metadata tables are not yet installed, coverage is reported as null, not as zero assignments.
- `php artisan taj:catalog-audit --details` emits JSON lines for products needing review, followed by a summary. It reports original product ID/code/name, missing-attribute state, unverified name hints, existing option IDs (if present), and individual image states. Keep this output internal; do not import it into another database. Product names mentioning an apparent fabric do not establish its composition (e.g. synthetic fur, lining, imitation leather).
- Registered image names must correspond to readable image headers in `public/images/products` on the node being checked. No network requests, thumbnails, uploads, automatic file repairs, attribute assignments, or deletions are performed. A readable header does not guarantee the entire image decodes or accurately depicts the item. Review the serving nodes separately if media is not shared. Do not substitute unrelated photos.
- Local audit: 265 visible products; 97 have at least one non-collection attribute, 168 have none; 32 of the latter have explicit name terms worth staff review and 136 have no terms recognized by the conservative hint list. No product notes were present on the 168. Some terms (lace, modal, georgette, organza, lycra, corduroy, cashmere) are not existing options and should be confirmed with staff before adding them.
- Local image audit: 54 have registered images whose headers are readable; 200 have no registered non-placeholder name; 11 have registered names but no local image file. Exact missing filenames were not found elsewhere in the project's public or storage directories. No image or product changes were made.
- After authorization and deployment of the audit command, run the read-only command against the current database on the intended node (ideally staging/current sanitized snapshot first). Review current output with staff, then assign only confirmed options via the POS catalog screen. Do not assume the local counts are valid for the server.


## Restored pre-pull storefront design (2026-12-20, local only)

- Recovered the older storefront visual template and its original storefront CSS/image/hero assets from the 2026-12-17 pre-pull stash (7930f718). The current catalog/POS source is retained; no branch reset, migration, DB import, product-photo changes, or production deployment.
- The new catalog request cancellation, discovery collections, bilingual attributes, unified mobile filter drawer, product detail/variant handling and the current WhatsApp checkout were preserved. Restored the old burgundy hero and cards, look navigation, footer, recent items, quick-view related items, local stock-watch UI, membership summary and cart animation; the old mobile filter implementation was deliberately omitted to prevent duplicate drawers. The old commerce JS with separate coupon/order-history/push endpoints was not merged: reconcile those authenticated/backend integrations separately before enabling.
- Local browser smoke: 3 look images and 3 look products loaded; catalog returned 12 first-page products, 5 collection cards, 8 fields. English and Arabic RTL, mobile 390px (no horizontal document overflow), collection selection, actual cotton filter (16 products), product quick view with Fabric/Cotton metadata, and mobile filter dialog verified. Adding a look item increased cart count, showed local feedback without automatically opening the bag; original localStorage cart/recent state restored, no checkout request or sale. JavaScript exceptions: zero.
- Campaign visuals are illustrative; the older look groups reference product IDs and must be reviewed against current production's newer records before publishing. Do not copy local data or product images. Keep the previous code/assets as a rollback release.
- Backup of the pre-restore template and source assets was retained in the developer's local temporary restore folder; Git stash is unchanged.


## Pre-release (staging / isolated production-like database)

1. Run the source tests using isolated in-memory SQLite and the existing CI checks. Never point test commands at production.
2. Run the production frontend build using the project's locked dependencies and documented Node 22 / Laravel Mix options in docs/frontend-deployment.md; generated assets are not tracked. Verify the build with node scripts/verify-frontend-build.cjs.
3. Validate the new product create/edit fields, catalog manager tabs, bulk add/remove, category restrictions, manual and automatic collections, existing product edit flows, POS stock/reservations, and customer storefront/WhatsApp cart (test number only).
4. Validate public API compatibility with the feature off and on. Check mobile at 390px, desktop, language switching, rapid changes, pagination and a product detail page. Confirm customer images and actual tax-inclusive prices.
5. Review exact pending migrations with artisan migrate:status --path=database/migrations/taj_catalog and inspect schema changes on staging. Do not use migrate:fresh, db:wipe or seeders.

## Production release (approval required; no action has been taken)

1. Obtain manager approval and agree on a low-traffic maintenance window. Verify a recent restorable production DB backup and file/media backup using docs/ERP_BACKUPS.md, check free space, primary role, and replica health. Record the current deployed revision and a rollback release.
2. Use the existing approved staged/atomic deployment pipeline. Build and verify frontend assets before switching the served release; keep the flag disabled and retain previous assets.
3. Apply ONLY these catalog migrations through the approved primary-node release process, after verifying the target is production and backup is valid:
   - 2026_12_17_000001_create_taj_catalog_tables.php
   - 2026_12_18_000002_create_taj_catalog_fields.php
   - 2026_12_18_000003_add_taj_catalog_management.php
   - 2026_12_23_000004_add_taj_main_store_categories.php
   The scoped Laravel command is php artisan migrate --path=database/migrations/taj_catalog --force (use the deployed PHP binary). Never run on multiple nodes. Verify migration state and replication before continuing.
4. With the flag disabled, verify old storefront, product editor, POS and reports. Then set TAJ_CATALOG_ENABLED=true through approved environment configuration, refresh config/view caches according to existing deploy procedure and recheck serving nodes.
5. Smoke test collections, catalog manager (admin only), product attribute assignment, availability/price consistency, Arabic/mobile, and test-number-only WhatsApp checkout. Monitor application logs, DB performance and POS continuity.
6. Assign real product attributes through the catalog manager/TajProductFields; use the "missing attributes" filter. No test products, fake assignments or local DB data should be deployed.

## Rollback

If any regression appears, disable TAJ_CATALOG_ENABLED and refresh configuration on all serving nodes. Revert to the recorded prior code/assets via the approved deployment mechanism if needed. Keep additive metadata tables in place during an emergency rollback: dropping them loses staff assignments. Only consider schema rollback after explicit approval and a verified backup. Do not restore a stale database over live sales merely to revert code.
## Release branch handoff (2026-12-23)

- The approved handoff is a separate GitHub feature branch only; no merge or production deployment has been performed. Existing release precautions above remain mandatory.
- The storefront now displays all active ERP main categories in both navigation and Shop by category, including categories with zero visible products. Each still filters the live catalog. The fourth scoped migration adds the 25 intended root category names and codes when missing, using server-generated IDs. Existing category names/codes (including soft-deleted rows) are preserved; any occupied code or non-active/non-root name match is logged for staff review. Do not import local IDs or product data. Check the resulting active categories on the production catalog after the approved migration.
- Five optimized illustrative WebP collection covers are bundled in public/images/store. They are selected by stable automatic collection rule, with manually uploaded covers taking precedence. Existing collection selection, stock and pricing behavior is unchanged.
- Local MySQL QA used an isolated disposable schema: the three catalog migrations applied; simulated products, sales, clients and stock rows were unchanged; 57 options and 7 automatic rules were created, with zero product-option assignments. The QA schema was removed. The actual production database schema and data have not been inspected.
- Fresh local production build and manifest verifier passed (126 chunks). Feature flag ON/OFF smoke verified storefront, products and categories return HTTP 200; discovery is intentionally HTTP 404 when disabled and HTTP 200 when enabled. The feature flag gates catalog functionality, not every storefront visual change; retain the prior code/assets as the fallback release.

### Additive category migration follow-up (2026-12-23)

- Four scoped migrations are now included. The fourth transaction only inserts missing root category names/codes into the existing ERP categories table; it never updates/deletes categories, restores soft-deleted rows, imports IDs, or assigns products.
- Inspect existing names/codes and category schema on staging and run the scoped migrations once on the approved primary node after verifying a restorable backup. Pause category-management writes while migrating to prevent concurrent duplicate inserts. Review the log warnings and resolve conflicts with staff, rather than forcing replacements.
- The fourth migration has an intentionally non-destructive down method; code rollback must preserve categories already assigned to products.
- Isolated local MySQL verification confirmed all 25 category names/codes match the local intended list, new IDs are generated by the QA database, re-running and down leave rows unchanged, and simulated existing ERP data is untouched. The disposable QA database was removed. Two isolated SQLite regression tests additionally cover active name matches, code conflicts, deleted rows and non-root categories.
