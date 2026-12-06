# Remediation roadmap

## Implementation progress

| Issue | Repository change | Remaining verification or rollout |
|---|---|---|
| [SEC-01](SECURITY_AUDIT.md#sec-01) | The Tejyug admin importer reads credentials from configuration and exits before database or HTTP access if they are missing. | Rotate and revoke the previous upstream credential and sessions. Review repository history exposure and validate the importer with a fake upstream. |
| [SEC-02](SECURITY_AUDIT.md#sec-02) | The global dashboard returns editorial data only to admins. Managers and reporters use their existing dashboards, and readers go to the public homepage. | Run the updated dashboard feature tests on PHP 8.4 or newer. |
| [SEC-04](SECURITY_AUDIT.md#sec-04) | Search results render title and excerpt highlights as React text and mark elements. | A render check passed for literal markup, case-insensitive matching and regex punctuation. Browser smoke testing remains open. |

Effort is an engineering estimate, excluding owner approval, external response, deployment windows and historical data cleanup of unknown size. Tasks within a phase can run concurrently when dependencies permit. Start OPS-02 planning during Phase 1 if a deployment decision is imminent. Keep production release on hold until the release gates are satisfied. Business rule changes, destructive data handling and credential actions require the responsible owners.

## Phase 1 — Critical fixes

| Issue and task | Effort | Dependencies | Expected benefit | Acceptance criteria |
|---|---|---|---|---|
| [SEC-01](SECURITY_AUDIT.md#sec-01) External admin credential committed | 0.5–1 day | Upstream account owner and secret store access. | Upstream admin exposure contained. | Confirm rotation with the owner. Run source/history secret scanning with redacted output and exercise configuration with a stubbed upstream. |
| [SEC-02](SECURITY_AUDIT.md#sec-02) Global editorial dashboard lacks role authorization | 1–2 days | Agree on default landing by role. | Editorial dashboard privacy restored. | Assert ordinary account responses omit editorial data and authorized staff retain access. |
| [SEC-03](SECURITY_AUDIT.md#sec-03) Verification and inactive status do not enforce staff access | 2–3 days | Verify email transport and approve inactive account transition. | Account states govern access. | Verify intended registration, email-change, 2FA, deactivation and existing-session behavior across roles. |
| [SEC-04](SECURITY_AUDIT.md#sec-04) Search interprets article text as HTML | 0.5–1 day | Preserve editorial highlight behavior. | Search renders safe highlights. | Use harmless markup-shaped fixture text and assert it remains text while real matches render as mark nodes. |
| [SEC-05](SECURITY_AUDIT.md#sec-05) Public uploads use client-chosen extensions | 1–2 days | Confirm supported media formats and static hosting controls. | Uploads retain a safe content/file contract. | Verify approved formats retain usable URLs, role restrictions hold and generated filenames use canonical suffixes. |
| [SEC-06](SECURITY_AUDIT.md#sec-06) Image import lacks destination and transfer controls | 2–3 days | Obtain approved upstream media origins and egress ownership. | Importer traffic stays in approved network boundaries. | Use fake transport and controlled vendor fixtures to confirm allowed origins and transfer limits. Review the worker egress policy. |
| [SEC-07](SECURITY_AUDIT.md#sec-07) Legacy imports bypass the rich HTML trust boundary | 2–4 days | Agree on supported historical rich content. | New and historical content use approved HTML rules. | Use harmless legacy markup fixtures and verify approved rendering, rejected elements and repeatable backfills. |
| [SEC-09](SECURITY_AUDIT.md#sec-09) Repository tracks a 75,546,624-byte database | 1–3 days | Coordinate with snapshot owner and DB-01. | Application artifacts ship without operational data. | Verify clean-install fixtures and artifact exclusions. Obtain a documented data classification and handling decision. |
| [DB-01](DATABASE_AUDIT.md#db-01) Bundled advertisement schema diverges from application schema | 2–5 days | Secure legacy snapshot and confirm field mappings with ad operations. | Predictable legacy and fresh upgrades. | Run isolated fresh and legacy migrations, compare row/counter totals, verify ad read/write queries and rehearse recovery. |
| [DB-02](DATABASE_AUDIT.md#db-02) Account deletion cascades into editorial content | 2–4 days | Editorial and privacy owners approve lifecycle semantics. | Author lifecycle preserves editorial records. | Delete a fixture author from both interfaces and verify public content, assets and expected attribution remain available. |
| [OPS-01](DEVOPS_AUDIT.md#ops-01) Runtime and CI checks do not match locked dependencies | 1–2 days | Select the supported PHP/Node runtime baseline. | Deterministic builds and enforceable runtime support. | Clean-install using the selected matrix and lockfiles. Require PHP tests, typecheck, lint and build. |

## Phase 2 — High-priority improvements

| Issue and task | Effort | Dependencies | Expected benefit | Acceptance criteria |
|---|---|---|---|---|
| [SEC-08](SECURITY_AUDIT.md#sec-08) Media listing and public write endpoints lack appropriate access and abuse controls | 1–2 days | Agree on editorial picker permissions and public rate limits. | Restricted media and manageable moderation writes. | Check reader and editor access, expected rate-limit response and preservation of legitimate guest submissions. |
| [DB-03](DATABASE_AUDIT.md#db-03) Conditional page migration rollback can drop original columns | 1–2 days | Legacy and fresh migration fixtures from DB-01. | Safe schema recovery. | Compare column and FK definitions across pristine and legacy fixtures before and after a rollback rehearsal. |
| [BE-01](ARCHITECTURE_REVIEW.md#be-01) Editorial writes can partially apply or race | 3–5 days | Document the current article state transition contract. | Consistent article state and audit history. | Inject DB/storage failures on fixtures and verify atomic relationships and consistent outcomes under competing workflow actions. |
| [BE-02](ARCHITECTURE_REVIEW.md#be-02) Category reorder skips hierarchy integrity checks | 2–3 days | Confirm hierarchy depth and ordering behavior. | Valid category graph after updates. | Verify valid partial reorder, invalid graph rejection and rollback on mid-batch failure. |
| [BE-03](ARCHITECTURE_REVIEW.md#be-03) Ad analytics accept unverified repeated events | 3–5 days | Agree on event deduplication, reporting and freshness. | Trustworthy ad event accounting. | Verify duplicates count once, ineligible ads do not increment and accepted events reconcile with aggregates. |
| [BE-04](ARCHITECTURE_REVIEW.md#be-04) Newsletter and scheduled publishing are incomplete | 4–8 days if enabled | Product approval and queue/mail setup if continuing. | Predictable jobs or removal of dormant obligations. | Verify batch completeness under concurrency, duplicate delivery prevention and retry recovery with fake mail. |
| [PERF-01](PERFORMANCE_AUDIT.md#perf-01) Public reads perform unbounded and write-heavy work | 3–5 days | Public response contracts and event durability requirements. | Bounded news pages and detail response cost. | Assert page caps and response shape, record query count/payload size and benchmark hot article traffic. |
| [DEP-01](DEVOPS_AUDIT.md#dep-01) Dependency advisory coverage is unavailable | 1–2 days | Connected advisory runner and release artifact metadata. | Visible and actionable advisory status. | Publish both scan outputs, reconcile installed/deployed versions and triage all actionable reports. |

## Phase 3 — Architecture and optimization

| Issue and task | Effort | Dependencies | Expected benefit | Acceptance criteria |
|---|---|---|---|---|
| [DB-04](DATABASE_AUDIT.md#db-04) Publication ordering and substring search need scale validation | 2–4 days | Representative database and performance targets. | Less sort work if verified on target workloads. | Compare plans and latency on representative cardinalities, document write cost and run multilingual relevance fixtures. |
| [FE-01](CODE_QUALITY_REPORT.md#fe-01) Ad UI assumes browser globals and incomplete modal behavior | 2–3 days | Existing ad placements and supported browser matrix. | SSR-safe ads and improved modal interaction. | Run server-render/hydration smoke tests and keyboard navigation on desktop and mobile. |
| [ARCH-01](ARCHITECTURE_REVIEW.md#arch-01) Routing and feature surfaces have drifted | 2–4 days | Confirm dormant consumers and active route inventory. | Discoverable active routing and smaller maintenance surface. | Compare route lists before and after cleanup and exercise all active staff and public links. |

## Phase 4 — Code quality and testing

| Issue and task | Effort | Dependencies | Expected benefit | Acceptance criteria |
|---|---|---|---|---|
| [FE-02](CODE_QUALITY_REPORT.md#fe-02) TypeScript and ESLint checks fail | 2–5 days | OPS-01 platform and check commands configured. | Stable compile-time feature contracts. | Run tsc --noEmit and eslint with zero errors, then smoke-test CMS editor and media workflows. |
| [QA-01](TESTING_AUDIT.md#qa-01) Reliability coverage misses major production workflows | 4–8 days | OPS-01 and upstream fixture access. | Release checks catch regressions in high-risk workflows. | Require green reproducible CI, capture result counts and demonstrate release-gate failures on known regressions. |
| [DEP-02](CODE_QUALITY_REPORT.md#dep-02) CKEditor distribution basis requires confirmation | 0.5–2 days plus owner review | Application distribution and license owner. | Documented release license basis. | Confirm the license basis and exercise all editor entry points in the release build. |
| [DEBT-01](CODE_QUALITY_REPORT.md#debt-01) Rich excerpt schema is disconnected from article workflow | 1–2 days | Editorial decision on formatted excerpts. | Consistent article excerpt contract. | Check create, edit and display with existing rows and new summaries, and verify downgrade behavior in fixtures. |
| [DEBT-02](CODE_QUALITY_REPORT.md#debt-02) Category fixture seeder does not parse | 0.5–1 day | Confirm which sample category dataset is supported. | Repeatable and valid category fixtures. | Require php -l and run the fixture seeder twice against an isolated disposable database if it is retained. |

## Phase 5 — Production excellence

| Issue and task | Effort | Dependencies | Expected benefit | Acceptance criteria |
|---|---|---|---|---|
| [OPS-02](DEVOPS_AUDIT.md#ops-02) Release, recovery and telemetry controls lack repository evidence | 4–8 days | Infrastructure owner, isolated staging and approved RPO/RTO. | Demonstrable rollout, recovery and incident detection. | Demonstrate staged deploy, node replacement with working media, restore against approved RPO/RTO and actionable alert delivery. |
