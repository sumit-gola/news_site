# Production readiness

**Release decision for this snapshot: hold.** A committed upstream administrative credential, editorial authorization gaps, unsafe content boundaries, destructive ownership defaults and drift between the bundled database and migrations require resolution. The deployment platform and current production controls were unavailable for verification.

| Gate | Evidence required |
|---|---|
| Secrets and repository data | Credential rotated and old sessions revoked by owner, source scans completed, snapshot classification and retention decisions documented. |
| Editorial access and browser safety | Role and lifecycle tests pass, internal data remains restricted, article text and imported markup remain safe, media serving and importer egress are constrained. |
| Reliable database upgrades | Clean and legacy upgrades validated, editorial ownership retained, reconciled ad telemetry and backups verified. |
| Reproducible release | Supported runtimes aligned using lockfiles, PHP and frontend checks green, dependency advisories triaged and licensing basis recorded. |
| Capacity and restoration | Staging SLOs, observability, backup restoration, rollback and owner sign-offs documented. |

## Health scores

Scores rate observed repository readiness, not service availability or measured performance. Deductions are the maximum weight less the awarded score for each category, using verified weaknesses and assurance gaps. Production readiness is capped by release-blocking severity. No additional severity multiplier enters the overall weighted average.

Start each assessed category at 100. Deduct for the material repository findings and missing release assurance summarized below. This is an expert rubric, not a count of open issues or a certification. Weights allocate 100% across assessed categories. The overall score is the rounded sum of category score × weight.

| Category | Score | Weight | Deduction | Rationale |
|---|---:|---:|---:|---|
| Architecture | 65/100 | 8% | 35 | CMS responsibilities fit one application. Route and workflow drift reduce clarity. |
| Security | 40/100 | 16% | 60 | Embedded credential, staff/data authorization and browser trust-boundary failures. |
| Backend Quality | 58/100 | 10% | 42 | Partial writes, inconsistent lifecycle checks and incomplete jobs. |
| Frontend Quality | 60/100 | 7% | 40 | Reusable UI and page chunks offset by type errors, unsafe search and SSR/focus gaps. |
| Database Optimization | 53/100 | 8% | 47 | Basic indexes and constraints exist, with schema drift, retention and sort costs. |
| API Design | 55/100 | 5% | 45 | Small active web-JSON surface. Ad event contracts and media authorization are weak. |
| Performance | 56/100 | 8% | 44 | Unbounded reads, synchronous counters and sampled sort work. |
| Scalability | 48/100 | 7% | 52 | Hot write paths and database-backed defaults. Capacity remains unmeasured. |
| Maintainability | 58/100 | 6% | 42 | Duplicate editorial logic, incomplete surfaces and failing static checks. |
| Testing | 42/100 | 8% | 58 | Meaningful auth/CRUD tests exist. Local suite cannot run and major workflows lack coverage. |
| DevOps | 45/100 | 6% | 55 | CI exists but runtime alignment, deterministic checks and release evidence are weak. |
| Observability | 32/100 | 4% | 68 | Basic /up and logs exist. Correlation, monitoring and alerting are unverified. |
| Production Readiness | 35/100 | 7% | 65 | Unresolved release-blocking security, data and reproducibility issues. |
| Overall Application Health | **50/100** | 100% | 50 | Weighted repository assessment. |

## Scope boundaries

Deployed topology and security controls, throughput and latency, live database engine and cardinalities, browser accessibility conformance, full vulnerabilities and licenses, test coverage results and restore objectives are unassessed. Category scores reflect the reviewed repository evidence only. See the [coverage checklist](ARCHITECTURE_REVIEW.md).
