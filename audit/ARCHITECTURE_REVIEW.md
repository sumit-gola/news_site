# Architecture review

## Runtime map

| Entry point | Flow and boundary |
|---|---|
| public/index.php and bootstrap/app.php | Laravel HTTP kernel loads session-backed web routes and the separate public frontend route file. Middleware shares Inertia props, applies framework CSRF to web writes and exposes /up. |
| Fortify provider and settings routes | Registration, login, reset, verification and 2FA views use Fortify. Eloquent User has hashed password casts and custom role and permission relationships. Profile changes clear verification when email changes. |
| routes/web.php and policies | Admin groups enforce role middleware. Editorial routes use controllers and Article, Category and Page policies. Reporters author drafts, submit for review and edit eligible own articles. Admin/manager paths review and publish under the policy. The general dashboard has a weaker boundary than the staff routes. |
| PublicFrontend.php | PublicController reads feeds, author/category/tag pages, search and article detail. PageController resolves CMS pages. Inertia serializes props to React. Web comment creation links a published article to guest/account identity and moderation status. |
| Public and admin ads | Admin CRUD writes targeting, status and media. A placement/device JSON endpoint feeds React hooks. Separate web POSTs update counters. |
| Media and editor | Article uploads, editor image upload, admin media library and authenticated picker endpoints use public disk paths backed by local storage in the repository config. Article form submits metadata, tags/categories and body. HTMLPurifier sanitizes normal article and page saves. |
| CLI and queues | Sitemap generator, public and authenticated Tejyug scrapers and image downloader run as Artisan commands. Seeders include sample content and alternate SQLite import. Two queued jobs are scaffolded. No application scheduler registration or job dispatch was found. |
| Frontend | Inertia React entry and optional SSR resolve page modules with import.meta.glob. Shared layouts, Radix components, Tailwind and CKEditor support public browsing and editorial management. |

Role and permission tables use custom polymorphic pivots. Articles and pages belong to users, article metadata is one-to-one, and category/tag/media associations use pivots. Categories and comments store parent references. The ad model is independent of the article aggregate. Integrations visible in source are upstream scraping and image downloads, HTTP delivery of public media, and Laravel mail configuration. The mail integration is used by framework authentication and scaffolded newsletter logic. A production integration inventory and webhook configuration were unavailable.

## API and integration behavior

The active JSON surface is /api/media and advertisement fetch, click and impression within Laravel's web routing and session/CSRF model. Article, Category and Comment API controller classes have no registered routes in the tracked bootstrap. Keep existing active endpoint URLs and JSON shapes during remediation. Version contracts if an external public API is actually launched. Media results are paginated while the ad fetch retrieves eligible records by device and placement and silently degrades in the client on API failure. Telemetry failures are also swallowed in the browser. Clarify maximum ad results, payload and error contracts, and measure failed tracking events.

CLI scrapers set HTTP timeouts and parse upstream HTML with fallback and exception-handling branches. The importer is sensitive to upstream markup, authentication and availability. For recurring authorized integrations, separate transport from parsing, bound concurrency and request sizes, retry transient failures with backoff and log structured outcomes without credentials. For one-off migration tools, fixture-based tests and resumable import checkpoints offer more immediate value than a circuit breaker. No active webhook signature path was found. No remote calls were made to Tejyug or media sources.

## Architecture judgment

Keep the Laravel/Inertia monolith. Framework controllers, route binding, policies and models fit the CMS. Extract the article write and transition logic where the same invariants span multiple actions, and centralize imported content sanitation. A repository layer over routine Eloquent queries would add complexity without resolving the identified failures. No formal circular dependency analysis ran. Backend and frontend contracts should converge around active routes and explicit Inertia prop shapes.

## Coverage checklist

| Scope | Coverage | Limitation |
|---|---|---|
| HTTP and identity | Reviewed route registration, Fortify actions/provider, access middleware, User relationships, settings, staff policies and dashboard payloads. | No HTTP role-matrix execution. |
| Editorial publishing | Reviewed list/create/edit/preview, write paths, state transitions, CMS pages, nested categories and article metadata. | Concurrency and migration rollback were not exercised. |
| Reader experience | Reviewed feeds, search, detail, author/taxonomy, static/CMS pages, comments, ad rendering and shared navigation. | Browser and assistive technology conformance unassessed. |
| Admin and JSON | Reviewed ads, comments, users, roles, media and route reachability of API controllers. | No live response captures or admin interaction. |
| Import and maintenance | Reviewed entry points, credential/timeout handling, persistence boundaries, scheduler/jobs, newsletter mail and sitemap presence. | External endpoints, source datasets and full import replay unassessed. |
| Schema and data | Reviewed migrations, relations and principal indexes. Inspected only SQLite metadata and query plans, plus an in-memory trial index. | Row contents, deployed schema, live data quality and engine plans unassessed. |
| UI and quality | Reviewed page structure and trust boundaries, selected shared components and editor/ads/media interactions. Ran repo-wide ESLint and TypeScript. | No line-by-line review of every UI primitive, no browser/SSR run, bundle measurements are from existing artifacts. |
| Tests and build | Reviewed suites, package scripts, workflows and manifests. Attempted Pest and both security audits. | PHP runtime, registry access and absence of operational access limited verification. |
| Infrastructure | Reviewed tracked app, session, cache, database, logging, storage, queue, public webroot and workflow configuration. | Ignored secrets, runtime values, remote CI history, hosting and branch protections excluded. |

## Findings
<a id="arch-01"></a>

### ARCH-01 Routing and feature surfaces have drifted

**Category** Architecture · **Severity** Medium · **Confidence** High · **Verification** Static confirmed

**Affected code** `bootstrap/app.php:13-20`, `routes/web.php:23-99,232-237`, `app/Http/Controllers/Api/ArticleApiController.php:18`, `resources/js/pages/admin/menus/index.tsx:62`

**Existing implementation** Only web, console and public route files are loaded. Some JSON controllers and admin pages have no active route. Dashboard query logic lives in a route closure.

**Root cause** Starter and unfinished features accumulated without a clear runtime inventory.

**Impact** Support and maintenance effort goes to unreachable code; integrations can assume endpoints are live.

**Recommended fix** Document the active surface and remove or complete dormant modules after confirming ownership.

**Proposed implementation** Move dashboard queries into a controller with a tested prop contract. Keep existing route names and URLs. Remove unreferenced API controllers and UI only after route and import inventory review.

**Estimated effort** 2–4 days

**Regression risks** External consumers or future branches may reference dormant contracts.

**Verification** Compare route lists before and after cleanup and exercise all active staff and public links.

<a id="be-01"></a>

### BE-01 Editorial writes can partially apply or race

**Category** Backend · **Severity** High · **Confidence** High · **Verification** Static confirmed

**Affected code** `app/Http/Controllers/ArticleController.php:227-259,344-369,395-473,481-545`

**Existing implementation** Article, meta, category/tag syncs and audit records are separate writes. Workflow checks precede updates.

**Root cause** The workflow lacks a shared transaction and compare-and-set transition. Public file operations have a separate lifecycle.

**Impact** Failed requests can leave partial metadata. Concurrent editorial actions can overwrite state or duplicate audit events.

**Recommended fix** Make DB mutations atomic and make transitions conditional on the expected prior state.

**Proposed implementation** Use a transaction for row, relationships and audit mutations. Use conditional update or lock/reload within the transaction for transitions. Stage new files and compensate on failure.

**Estimated effort** 3–5 days

**Regression risks** Bulk behavior, approval history and uploads require compatibility checks.

**Verification** Inject DB/storage failures on fixtures and verify atomic relationships and consistent outcomes under competing workflow actions.

<a id="be-02"></a>

### BE-02 Category reorder skips hierarchy integrity checks

**Category** Backend · **Severity** High · **Confidence** High · **Verification** Static confirmed

**Affected code** `app/Http/Controllers/CategoryController.php:187-193,244-263`, `app/Models/Category.php:135-141`

**Existing implementation** reorder validates existence and updates each parent_id directly. update has separate ancestry validation.

**Root cause** The batch path bypasses the rule used by single updates and writes the graph incrementally.

**Impact** Invalid or partial trees can remove categories from navigation or break recursive traversal.

**Recommended fix** Validate the complete proposed graph and commit one atomic reorder.

**Proposed implementation** Normalize IDs, reject duplicate nodes and cycles across persisted and incoming parent edges, then apply changed rows inside a transaction with concurrency protection.

**Estimated effort** 2–3 days

**Regression risks** Drag-and-drop clients may submit partial trees and expect stable sort order.

**Verification** Verify valid partial reorder, invalid graph rejection and rollback on mid-batch failure.

<a id="be-04"></a>

### BE-04 Newsletter and scheduled publishing are incomplete

**Category** Backend · **Severity** Medium · **Confidence** High · **Verification** Static confirmed

**Affected code** `routes/console.php:6-8`, `app/Jobs/PublishScheduledArticlesJob.php:19-30`, `app/Jobs/SendNewsletterJob.php:19-35`, `config/queue.php:43`, `database/migrations/2026_01_01_000008_create_articles_table.php:22`

**Existing implementation** No schedule or dispatch was found. Publishing expects scheduled_at and scheduled state outside fresh migrations. Newsletter references a missing model and sets timeout 120 against default retry_after 90 on the database queue.

**Root cause** Scaffolded workflows were never wired to schema, operational scheduling or delivery state.

**Impact** Enabling these routes/jobs as-is can fail or duplicate mail during retries. The publisher mutates the same predicate used by offset batching.

**Recommended fix** Retire unused functionality or approve and complete it before enabling.

**Proposed implementation** For publishing use stable ID batching and conditional transitions with scheduler locking. For newsletter add a consent-backed subscriber model and unique delivery ledger; align timeout below retry_after and define failed-job recovery.

**Estimated effort** 4–8 days if enabled

**Regression risks** New scheduling and email rules require editorial and consent decisions.

**Verification** Verify batch completeness under concurrency, duplicate delivery prevention and retry recovery with fake mail.

<a id="be-03"></a>

### BE-03 Ad analytics accept unverified repeated events

**Category** API · **Severity** High · **Confidence** High · **Verification** Static confirmed

**Affected code** `app/Http/Controllers/AdvertisementController.php:45-61`, `routes/web.php:235-237`, `resources/js/components/ads/useAds.ts:28-29,63-70`

**Existing implementation** trackImpression and trackClick increment model counters directly. Browser memory only suppresses repeated impressions locally.

**Root cause** The backend has no event eligibility, durable deduplication or explicit throttle at these routes.

**Impact** Ad reporting admits duplicated or out-of-window events and generates contention on popular ad rows.

**Recommended fix** Validate ad eligibility and use bounded, deduplicated events with rate limiting.

**Proposed implementation** Issue a short-lived delivery event ID, persist or buffer accepted events with a unique event key and aggregate counters asynchronously. Define separate click and impression semantics.

**Estimated effort** 3–5 days

**Regression risks** Existing metrics and reporting comparisons need migration planning.

**Verification** Verify duplicates count once, ineligible ads do not increment and accepted events reconcile with aggregates.
