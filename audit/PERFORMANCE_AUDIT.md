# Performance and scalability audit

## Observed evidence

- SQLite plans are documented in [DATABASE_AUDIT.md](DATABASE_AUDIT.md). They identify sorting work and the proposed index shape. No response latency, throughput, queue delay, CPU or memory load was measured.
- The existing public/build/assets directory has a 1,327,678-byte rich-text-editor JS chunk, a 287,838-byte editor CSS chunk, a 473,976-byte app JS chunk and a 448,970-byte app CSS chunk. These are raw stored bytes and may reflect an earlier build. Compressed transfers, per-route downloads and current bundle regeneration were not measured.
- The Inertia client uses lazy page imports. Validate which editor chunks enter initial article-create/edit loads and which libraries are duplicated before changing bundling. Public runtime work includes multiple placement ad requests, homepage category query fan-out, result serialization and writes on detail reads. Shared Inertia navigation has a 900-second cache in HandleInertiaRequests; distinct controller navigation queries should be compared before consolidating.
- Database-backed sessions, cache and queue are local configuration defaults. Moving them or serving media from shared storage should follow capacity evidence and deployment needs. Cache invalidation should run after successful content commits and consider category cache refresh and public ad schedules. Benchmark cold/warm caches and stampedes on hot keys.

## Capacity hypotheses

Concurrency is simultaneous active demand, independent of request rate. Results depend on workload mix, hardware, engine, cache hit rate and service configuration.

| Scenario | Expected pressure | Measurement needed |
|---|---|---|
| 100 concurrent users | Hot article counters, ad lookups and concurrent browser assets can concentrate work. | Separate homepage, article, ad and editing p50/p95/p99, queries per request, response bytes, lock waits and error rates. |
| 1,000 concurrent users | Cache misses and synchronous writes can pressure PHP pools and DB connections. Database sessions and queues compete for the same database under defaults. | Warm/cold traffic and burst tests with worker queues, pool saturation, DB wait profile and replication lag where relevant. |
| 10,000 concurrent users | Origin and DB become sensitive to cache hit rates, shared media and hot rows. | Measure CDN offload, autoscaling, failover, cache recovery and event aggregation lag with representative traffic. |
| 1 million records | Feed ordering, exact counts, wildcard search and author/taxonomy filters become candidates for costly plans. | Capture engine EXPLAIN plans, realistic data distributions, pagination depth and index write overhead. |
| 10 million records | Search, related articles, aggregate dashboards and archival traffic can compete with editorial writes. | Benchmark full-text relevance/latency, cursor feeds, data growth and backup/restore duration. |
| 100 million records | Search indexes, lifecycle policies and restore objectives dominate design choices. Partitioning may help only when workload and retention align with the partition key. | Run ingestion, retention, capacity and failover exercises and document replication and recovery budgets. |

No user-count or record-count target has been demonstrated.

## Findings
<a id="perf-01"></a>

### PERF-01 Public reads perform unbounded and write-heavy work

**Category** Performance · **Severity** High · **Confidence** High · **Verification** Static confirmed. Cost unmeasured

**Affected code** `app/Http/Controllers/PublicController.php:19-41,65-117,125-164,419-427`, `app/Http/Controllers/PageController.php:208-214`

**Existing implementation** News passes request per_page directly to paginate. Article detail loads all approved threads and increments views synchronously. Home queries articles per selected category.

**Root cause** Read paths reuse wide models and put counters and full threads on the response path.

**Impact** Large requests inflate database work and payloads. Viral articles create write contention and expensive render paths.

**Recommended fix** Bound result sizes, slim list projections and separate counters and comment fetches from page rendering.

**Proposed implementation** Validate per_page between 1 and an agreed cap, use explicit card fields, paginate threads and batch view updates with a clear durability target. Measure home queries before replacing bounded category loops.

**Estimated effort** 3–5 days

**Regression risks** Displayed counts may become eventually consistent and older comment links need handling.

**Verification** Assert page caps and response shape, record query count/payload size and benchmark hot article traffic.
