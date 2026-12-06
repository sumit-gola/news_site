# DevOps and deployment audit

## Repository controls and gaps

GitHub Actions defines tests and lint workflows targeting develop, main, master and workos; actual branching rules and protection are unknown. Tests build frontend assets and invoke Pest. Lint uses in-run modifying commands, with the auto-commit step commented out. The local composer setup command generates a key and runs migrate --force. Treat deployment and local onboarding as distinct procedures with separately controlled databases. No tracked Docker/production orchestration, release workflow, external health checks or disaster recovery automation was found in the 320-file inventory.

The sample .env targets local debug, SQLite, database queue/cache/session and local HTTP. It is a development template. Runtime environment values and secret material were deliberately excluded. Confirm production debug is off, TLS is enforced, cookie flags are appropriate, document root is public, media execution is disabled and Laravel writable directories have least privilege. Header policies and CORS require live deployment evidence. S3 is configured as an option, while current media use explicitly selects the local public disk. A multi-node deployment needs durable shared storage and stable URLs.

The production worker supervisor, retry/timeout pairing, queue priorities and failure notifications are unknown. Local scripts use queue:listen with one try and one branch disables timeout. Database failed-job storage exists by config/migration, but operations ownership, redrive and scheduler cadence are unverified. Keep the dormant jobs unavailable to production until BE-04 is resolved.

The basic /up endpoint and Laravel log channels are present. Exceptions bootstrap lacks custom reporting, and application activity logs provide selected domain events. Validate request correlation IDs, structured redacted logs, queue lag, failed job alerts, DB lock and capacity metrics, error tracking and uptime probes. Define retention durations and access for guest data and audit trails. Confirm backup encryption, restore cadence and agreed RPO/RTO using controlled restore tests. Avoid environment-specific assumptions about upstream integrations and third-party availability.

## Dependency audit evidence

Composer's installed-package audit failed to reach Packagist advisory services. npm audit failed at its bulk advisory endpoint. The audit therefore places no known-vulnerability assurance on either lockfile. Version evidence is local and does not establish deployed versions. Use a trusted connected scan and reconcile output to immutable release artifacts. A public registry connection failure was observed; no dependency installs, lockfile refreshes or upstream commands ran.

## Findings
<a id="ops-01"></a>

### OPS-01 Runtime and CI checks do not match locked dependencies

**Category** DevOps · **Severity** High · **Confidence** High · **Verification** Tool and static verified

**Affected code** `composer.json:12`, `composer.lock`, `.github/workflows/tests.yml:22,41`, `.github/workflows/lint.yml:16-43`

**Existing implementation** Root PHP constraint is ^8.3 and the test matrix includes 8.3. Installed Symfony 8.0.7 requires PHP >=8.4. CI installs npm packages with npm i and lint workflow grants contents write.

**Root cause** Runtime support and lockfile resolution were changed independently. Quality workflow mutates files before validation.

**Impact** A supported matrix entry cannot install the current locked set. Type failures can reach build and deployment without an explicit gate.

**Recommended fix** Choose a supported platform consistent with the lock and make builds deterministic.

**Proposed implementation** Declare PHP >=8.4 within the supported major or resolve an 8.3-compatible lock by design. Use npm ci, permissions contents: read, non-mutating check commands and immutable action refs.

**Estimated effort** 1–2 days

**Regression risks** Deployment platforms might still run PHP 8.3. Confirm compatibility before moving the floor.

**Verification** Clean-install using the selected matrix and lockfiles. Require PHP tests, typecheck, lint and build.

<a id="ops-02"></a>

### OPS-02 Release, recovery and telemetry controls lack repository evidence

**Category** DevOps · **Severity** High · **Confidence** Medium · **Verification** Repository gap confirmed. Hosted controls unverified

**Affected code** `bootstrap/app.php:13-20,35-37`, `public/.htaccess`, `config/filesystems.php:41-59`, `config/logging.php`, `.github/workflows`

**Existing implementation** Repository supplies /up, default channels, local public storage and quality workflows. No production deployment or restore automation was found.

**Root cause** Production operating contracts are external or undocumented.

**Impact** TLS, headers, probe fidelity, durable shared media, rollback and incident detection remain release risks.

**Recommended fix** Verify hosted controls and make the release, rollback and recovery process reproducible.

**Proposed implementation** Add versioned build artifacts, staged migration and restore runbooks, isolated dependency readiness probes, external TLS/security headers, structured logs with redaction and request IDs, and alerts for failures, queues and DB capacity.

**Estimated effort** 4–8 days

**Regression risks** Over-strong readiness dependencies can destabilize rollouts. Media migration requires URL compatibility.

**Verification** Demonstrate staged deploy, node replacement with working media, restore against approved RPO/RTO and actionable alert delivery.

<a id="dep-01"></a>

### DEP-01 Dependency advisory coverage is unavailable

**Category** Dependencies · **Severity** Medium · **Confidence** High · **Verification** Tool verified for connectivity. Advisory status unverified

**Affected code** `composer.lock`, `package-lock.json`, `.github/workflows`

**Existing implementation** Both npm and Composer audit calls failed to connect to advisory sources; CI has no advisory gate in tracked workflows.

**Root cause** Supply-chain checks rely on unmanaged registry access and lack a policy in CI.

**Impact** Advisory status, abandonment and upgrade urgency remain unknown.

**Recommended fix** Run the full advisory tools on a registry-connected trusted runner and verify against lock and deployed versions.

**Proposed implementation** Add Composer and npm audits plus license/SBOM review in CI. Retain reports and document owned, time-bounded exceptions.

**Estimated effort** 1–2 days

**Regression risks** Registry outages and noisy reports can block deployment if uncontrolled.

**Verification** Publish both scan outputs, reconcile installed/deployed versions and triage all actionable reports.
