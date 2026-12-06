# Performance optimization report

## Scope and runtime

Baseline commit was 1831f80 on main. Reviewed the previous [performance audit](../audit/PERFORMANCE_AUDIT.md) and [database audit](../audit/DATABASE_AUDIT.md), then traced the current public homepage, news listing, article detail, category/tag/author pages, search, Admin article listing and editor. Advertisement and retired role code was already absent from the request paths.

PHP CLI is 8.2.36, installed Composer dependencies require PHP 8.4 or newer, and the available alternate local CLI is PHP 8.3. Node is 26.13.1. Before and after, Pest stops at Composer bootstrap and the Vite production build stops in Wayfinder before transforming modules. No full Laravel HTTP request times, Inertia payload sizes, runtime slow-query traces or live end-to-end query counts could be measured.

## Changes

| Area | Observation and change | Preserved behavior |
|---|---|---|
| Public article cards | Full article bodies were loaded and serialized for list and sidebar cards. Public card queries now select the displayed article fields and load only the author or categories where consumed. | Existing filters, sorts, numbered pagination, images and public bylines. Article detail still has the full body and metadata. |
| Homepage category groups | Each root category loaded articles and then hydrated related models separately. A per-category eager-load limit batches the published top four, including articles assigned to multiple categories. | Existing root limit, group membership, publication ordering and exclusion of empty groups. The sampled legacy SQLite data produced identical ordered IDs for six groups. |
| Author page | An independent article count repeated the paginator count. Use the paginator total and retain the same views sum. | Same published-article and view totals under stable data. |
| Article detail | Related and trending cards hydrated full rows. Comment queries selected fields such as email and IP that the serializer does not use. | Same related and trending sort, approved nested threads, approved count and synchronous view increments. The view write and comment count query remain. |
| Admin and editorial lists | Rows loaded article bodies and whole relationship models. Editorial index now loads the fields used by the table. Admin index keeps the read-time and word-count metadata it displays. One conditional aggregate replaces five summary queries. | Admin authorization, role protections, dates, sort, status filtering, image fallback and permission flags. Status filtering still occurs after summary calculation. |
| Inertia shared props | Public navigation was eager in public controller responses, and the shared pending-comment query could run for guests and non-admin accounts. Navigation props are now lazy, with the existing shared CMS PageShow cache used only there. Pending counts are evaluated for admins, who use the sidebar badge. | Public navigation tree shape and existing cache lifetime for CMS PageShow. Guest/non-admin responses keep a zero pending count. |
| Frontend media | Homepage carousel images all had the same fetch priority. The first image is prioritized, with the remaining carousel images at low priority. Lower homepage category features and article related-card images can load lazily. | Image URLs, carousel timing, dimensions, layout and main article image behavior. |

No persistent article/list cache was added. Publish, unpublish, edit and category changes continue to reach uncached article queries. CMS PageShow already uses a separate navigation cache with a 15-minute TTL. Cache invalidation on every category write and import path remained unverified, so this work does not extend that cache to other pages.

## Measurements

The bundled database was opened read-only with SQLite 3.54.1. For sampled queries, selected rows were encoded as JSON in memory and only aggregate sizes were recorded. The figures exclude relations and the HTTP/Inertia envelope. They are comparable measurements of SQL-row projection and do not represent network payload sizes.

| Sample | Rows | Before selected-column JSON | After selected-column JSON |
|---|---:|---:|---:|
| Publication-ordered feed | 12 | 84,245 B | 23,173 B |
| Update-ordered Admin listing | 20 | 150,318 B | 40,833 B |
| Approved root comment sample | 1 | 240 B | 106 B |

Local SQL-only timing medians use the same statements except selected columns, alternating baseline and optimized queries. The fresh-connection run uses nine fresh database connections per variant. It does not flush the OS filesystem cache. The warm run uses 25 measurements per variant on an already-open connection. Values include query execution and PHP row fetch, omit HTTP and rendering, and are specific to this checkout and machine.

| Sample | Fresh connection median | Warm connection median |
|---|---:|---:|
| Publication-ordered feed | 462.135 ms → 111.214 ms | 786.541 ms → 201.925 ms |
| Update-ordered Admin listing | 1,084.323 ms → 247.196 ms | 1,142.388 ms → 199.817 ms |

The conditional Admin summary matched five independent counts for unfiltered, text-filtered and empty results. The homepage batching comparison validates membership and order on the sampled categories. Production-engine elapsed time and Laravel query timings remain unmeasured.

Expected query counts below are source-derived estimates for populated result sets, excluding route binding, session/cache work and other shared props. They are not runtime instrumentation.

| Portion | Before | After |
|---|---:|---:|
| Homepage category article/author/category loads for six populated roots, excluding the root lookup | 18 | 2 |
| Admin summary for one set of filters | 5 | 1 |
| Admin table page with populated author, meta, category and tag relationships, including the pagination count | 6 | 5 |
| Author listing and statistics, including paginator and related row queries but excluding author lookup, sidebar and categories | 7 | 4 |
| Article detail related and trending queries on a populated story | 6 | 3 |

## Database plans and approval items

| Query shape | Bundled SQLite plan |
|---|---|
| Published feed | Status index and temporary sort for publication order. |
| Substring search with tag fallback | Status index, correlated indexed tag membership, and temporary sort. LIKE predicates retain existing behavior, including Hindi and English content. |
| Category feed | Status index and covering article/category pivot lookup, followed by a temporary sort. |
| Author feed | Author index followed by a temporary sort. |
| Approved root comments | Article/status/parent index, followed by a temporary sort. |
| Admin update-ordered listing | Article table scan and temporary sort. |

A schema-only SQLite trial of `(status, deleted_at, published_at, id)` changed the feed plan to a bounded index search with no temporary sort. No schema change was made. Before adopting it, check the target database engine with representative volumes and compare query plans, storage and article write costs. Explore an Admin index on `(deleted_at, updated_at)` only if production traces confirm the table scan matters. Substring search and indexed search are separate product decisions because tokenization and ranking can change results.

The public news route still defaults to 12 and accepts the existing per_page behavior. The owner chose to keep the current page-size behavior, so no upper cap was added. Comment pagination and async view buffering are deferred since they would change what is visible or when counters are recorded.

## Build artifact inspection

Existing manifest and assets were inspected. The table sums distinct transitive static JS and CSS referenced from the application entry and each route page. Raw bytes are disk sizes for an existing build. They exclude compression, browser cache, network overhead and dynamic imports. A fresh artifact could not be built.

| Route | Static JS bytes | Static CSS bytes | CKEditor on static path |
|---|---:|---:|---|
| Home | 603,714 | 448,970 | No |
| News index | 599,231 | 448,970 | No |
| Article detail | 611,358 | 448,970 | No |
| Category | 606,852 | 448,970 | No |
| Author | 599,325 | 448,970 | No |
| Search | 591,419 | 448,970 | No |
| Admin article index | 627,092 | 448,970 | No |
| Article create | 656,137 | 448,970 | No |
| Article edit | 1,987,196 | 736,808 | Yes |

The current imports likewise associate CKEditor with article editing and CMS page forms. Moving it behind asynchronous editor initialization would change authoring behavior. Public routes already exclude it from their static import paths in the inspected artifact. Actual network transfers, LCP, before/after bundle sizes and browser responsiveness are unmeasured.

## Validation and remaining risks

- Changed PHP files and the focused feature test pass PHP syntax checking. Whitespace checks passed.
- TypeScript results and ESLint counts are recorded below. The project already had unrelated diagnostics.
- Feature coverage was added for the grouped homepage, search result payload, author links, nested approved comments, view increment, editorial summary and Admin authorization. Pest could not execute under the installed PHP.
- The batched homepage uses Laravel's per-parent relation limit. Validate the generated SQL, tie ordering for identical publication timestamps, and plans on the deployed database. The legacy SQLite snapshot comparison used representative SQL rather than the running Laravel query builder.
- Run PHP 8.4 feature and browser smoke checks for publish, unpublish, edit, content freshness, mobile rendering, Admin access and image loading. Measure complete HTTP responses, Inertia bytes, database queries and Web Vitals under comparable cache conditions before making a production performance claim.

| Check | Baseline | After |
|---|---|---|
| TypeScript | 14 diagnostics | Same 14 diagnostics, exit 2 |
| ESLint | 654 errors, 9 warnings | 654 errors, 9 warnings |
| PHP syntax | Existing changed PHP paths inspected | Modified PHP and regression test parse |
| Pest and production Vite build | Blocked by PHP version | Same blocker |
| HTTP response times, Inertia bytes and browser interaction | Unmeasured | Unmeasured |
