# Database audit

## Schema and integrity

The migrations define identity, sessions, cache, queue, roles/permissions, activity, articles, article metadata, category/tag/media pivots, hierarchical categories, languages, pages, comments and ads. Core slugs and article metadata linkage have uniqueness constraints. The category and tag pivots constrain duplicate associations. SQLite schema metadata disclosed a legacy database shape. No row values, migration record contents, data modifications or backups were accessed.

The critical lifecycle decision is authorship retention on account deletion. Agree on a retention policy for editorial content, moderation records, logs, media and backups before changing these foreign keys. Evaluate tag-first pivot indexes and querying filters on actual engine plans. Check category slug indexes for redundancy before removing any. Moves involving the hierarchy and approval need transaction boundaries. Assess deterministic batches and deadlock/retry policy on the selected production engine.

## Query plan evidence

Executed EXPLAIN QUERY PLAN using SQLite3 OPEN_READONLY. Sampled the published feed with status, soft-delete and non-null publication filtering and stable ordering by published_at and id. The bundled database returned SEARCH articles USING INDEX articles_status_index (status=?) then USE TEMP B-TREE FOR ORDER BY. A title-substring variant also used the status index and a temp sort. The approved top-level comment query used comments_article_id_status_parent_id_index with a temp sort. These describe query shape, independent of runtime timings or data volume.

Copied just the articles schema and indexes into an empty in-memory SQLite database and evaluated CREATE INDEX candidate_feed ON articles(status, deleted_at, published_at, id). The same feed query used candidate_feed (status=? AND deleted_at=? AND published_at>?) without a reported temp sort. This is planner evidence from an empty schema trial. Test index selectivity, insert/update cost, storage and ordering on a representative replica of the actual production database before adopting.

Use public-feed cursor pagination only where the product accepts next/previous semantics rather than jumping to numbered pages. At larger volumes, evaluate full-text indexing and precomputed aggregates before adding more single-column indexes. Retention and archival, backup schedule and restore history require production evidence.

## Findings
<a id="db-01"></a>

### DB-01 Bundled advertisement schema diverges from application schema

**Category** Database · **Severity** High · **Confidence** High · **Verification** Read-only schema verified

**Affected code** `database/database.sqlite`, `database/migrations/2026_04_17_000001_create_advertisements_table.php:14-50`, `app/Models/Advertisement.php:19-36,56-72,103-110`

**Existing implementation** The snapshot uses older fields including total_impressions and lacks placement_type, media_type and impressions_count used by current code.

**Root cause** A legacy snapshot and current migrations are treated as interchangeable database sources.

**Impact** Current ad queries are incompatible with the untouched snapshot. Production schema and migration state are unknown.

**Recommended fix** Define separate fresh installation and legacy upgrade paths with explicit mapping and validation.

**Proposed implementation** Create a forward data migration or controlled import that maps placements, counters and media to the current schema. Keep a recoverable backup and avoid guessing field mappings.

**Estimated effort** 2–5 days

**Regression risks** Counter history, ads and targeting semantics may be changed.

**Verification** Run isolated fresh and legacy migrations, compare row/counter totals, verify ad read/write queries and rehearse recovery.

<a id="db-02"></a>

### DB-02 Account deletion cascades into editorial content

**Category** Database · **Severity** High · **Confidence** High · **Verification** Static confirmed

**Affected code** `database/migrations/2026_01_01_000008_create_articles_table.php:16`, `database/migrations/2026_03_25_000001_create_pages_table.php:19`, `app/Http/Controllers/Settings/ProfileController.php:47-56`, `app/Http/Controllers/Admin/UserController.php:108-137`

**Existing implementation** Articles and pages use user_id constrained()->cascadeOnDelete(). Profile and admin flows delete the user.

**Root cause** Auth identity lifecycle and content ownership share a destructive foreign-key policy.

**Impact** Account cleanup can physically delete articles and pages, bypassing normal content soft-delete paths and removing dependent rows.

**Recommended fix** Approve an editorial retention rule. Reassign or anonymize bylines before deleting an account.

**Proposed implementation** In one transaction, transfer owned content to an archival identity or adopt a nullable author reference with a preserved public byline. Keep session revocation separate from authorship.

**Estimated effort** 2–4 days

**Regression risks** Bylines, owner permissions and privacy requirements need validation.

**Verification** Delete a fixture author from both interfaces and verify public content, assets and expected attribution remain available.

<a id="db-03"></a>

### DB-03 Conditional page migration rollback can drop original columns

**Category** Database · **Severity** Medium · **Confidence** High · **Verification** Static confirmed. Rollback not run

**Affected code** `database/migrations/2026_03_25_000001_create_pages_table.php:18-27`, `database/migrations/2026_03_25_000002_update_pages_table_add_columns.php:20-50`

**Existing implementation** up checks hasColumn. down drops every listed column if present.

**Root cause** The rollback does not know which schema objects its forward path added.

**Impact** Rollback can remove page metadata or relations that already existed.

**Recommended fix** Design a forward reconciliation and make rollback policy explicit.

**Proposed implementation** Use explicit baseline versions and separate alterations by ownership. For irreversible transforms, document restoration from a validated backup rather than dropping inherited columns.

**Estimated effort** 1–2 days

**Regression risks** Changing historical migrations can produce fresh and upgraded schema differences.

**Verification** Compare column and FK definitions across pristine and legacy fixtures before and after a rollback rehearsal.

<a id="db-04"></a>

### DB-04 Publication ordering and substring search need scale validation

**Category** Database · **Severity** Medium · **Confidence** High · **Verification** Read-only plan verified on bundled SQLite

**Affected code** `app/Http/Controllers/PublicController.php:19-41,299-315`, `database/migrations/2026_01_01_000008_create_articles_table.php:27-29`

**Existing implementation** Migration creates separate status and published_at indexes. The sampled ordered queries used the status index and a temporary B-tree.

**Root cause** The existing index order does not serve the sampled filter and sort together. Leading wildcard search stays a residual predicate.

**Impact** Ordered feeds and search can get more expensive as the published set grows. No latency was measured.

**Recommended fix** Test a composite feed index and evaluate a multilingual full-text option against existing search behavior.

**Proposed implementation** Evaluate (status, deleted_at, published_at, id) with deterministic published_at/id ordering. Compare plans and load results before adopting. Introduce engine-appropriate full-text search separately.

**Estimated effort** 2–4 days

**Regression risks** New indexes increase write overhead. Tokenization can alter Hindi and English search matches.

**Verification** Compare plans and latency on representative cardinalities, document write cost and run multilingual relevance fixtures.

## Proposed index and feed query

Use the index only after representative testing. The query illustrates stable ordering and narrow projection. Apply Laravel soft-delete and publication semantics consistently in the actual Eloquent path.

```sql
CREATE INDEX articles_public_feed_index
    ON articles (status, deleted_at, published_at, id);

SELECT id, title
FROM articles
WHERE status = 'published'
  AND deleted_at IS NULL
  AND published_at IS NOT NULL
ORDER BY published_at DESC, id DESC
LIMIT 12;
```
