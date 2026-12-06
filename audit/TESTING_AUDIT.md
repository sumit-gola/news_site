# Testing and reliability audit

| Command / evidence | Actual result |
|---|---|
| php vendor/bin/pest --do-not-cache-result | Exit 1 before test discovery. PHP CLI 8.2.36. Composer autoload rejects PHP below 8.4 with the installed set. Zero tests ran. Local WinGet entries contained PHP 8.2 and 8.3 only. |
| npm.cmd run types:check | Exit 2 with 17 diagnostics. Errors included nullable input refs on article creation, missing BreadcrumbItem/PaginatedData exports and active media/UI contract errors. |
| npm.cmd run lint:check | Exit 1, 797 problems including 787 errors and 10 warnings, with 737 errors marked autofixable. No fixes applied. |
| php -l on 130 tracked PHP files | 129 passed, one failed. CategorySeeder.php has an unmatched closing brace at line 142. See [DEBT-02](CODE_QUALITY_REPORT.md#debt-02). |
| SQLite query plans | Read-only results plus in-memory candidate plan, recorded in the database review. |
| npm and Composer audit | Both returned exit 1 for registry/advisory connectivity. See DevOps report. |

Tests cover login, throttling, password confirmation/reset, registration, email verification notifications, 2FA challenge, account management, dashboard access and article CRUD/publishing/ownership, plus a sample unit test. Pest feature tests use RefreshDatabase with SQLite in memory, synchronous queue and array stores. This setup is useful for request contracts and insufficient for production locking, cookie/TLS, queue redelivery or media object storage. Test coverage percentage and GitHub Actions status are unknown. Build, browser, performance and recovery tests did not run. A main-repository build can regenerate Wayfinder sources and build assets, so the audit inspected existing artifacts.

For release verification, make the tests in each issue record part of the acceptance suite. Include denial cases for enrollment and roles, imported content fixtures, account deletion, rollback, comment/ad abuse controls, dependency and asset build gates and staging restore. Keep testing isolated from the checked-in database and any upstream account.

## Findings
<a id="qa-01"></a>

### QA-01 Reliability coverage misses major production workflows

**Category** Testing · **Severity** High · **Confidence** High · **Verification** Static and tool verified

**Affected code** `tests/Pest.php:14-16`, `tests/Feature/Articles/ArticleCrudTest.php`, `phpunit.xml:22-34`, `.github/workflows/tests.yml:19-56`

**Existing implementation** Feature suite uses SQLite in memory, sync queues and array-backed mail, cache and sessions. Available PHP could not start the suite.

**Root cause** Starter auth coverage and article CRUD tests do not exercise production integrations and failure semantics.

**Impact** Authorization regressions, database drift, concurrent writes and delivery failures can pass routine checks.

**Recommended fix** Restore executable CI and add regression coverage for prioritized issues and production-engine contracts.

**Proposed implementation** Add role-matrix tests, legacy/fresh migration jobs, storage-failure tests, concurrent state tests and a browser smoke suite for authoring, discovery and ads.

**Estimated effort** 4–8 days

**Regression risks** Tests using real shared services need isolated fixtures and cleanup.

**Verification** Require green reproducible CI, capture result counts and demonstrate release-gate failures on known regressions.
