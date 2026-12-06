# Security audit

Source review organized around OWASP ASVS access control, validation and encoding, file handling, sessions, and configuration. No exploitation, external authentication, credential checks or live application traffic occurred. Severity reflects impact plus practical prerequisites. Critical SEC-01 assumes the embedded credential may still be valid and requires ownership confirmation and immediate rotation. [OWASP ASVS](https://owasp.org/projects/asvs)

| Control | Evidence and limits |
|---|---|
| Access and object authorization | Laravel policies cover many CRUD paths. Dashboard, account state, media and upload gaps are below. Article ownership tests exist. Admin role changes inherit the admin route boundary. |
| Injection and traversal | Sampled Eloquent query filters and the author lookup use parameter binding. Write paths commonly map or validate fields. No SQL injection, command injection or traversal was established in the reviewed call paths. Public pagination and type validation still need tightening. |
| Script handling | Editor writes use HTMLPurifier and standard React text nodes escape text. Search and legacy import paths bypass corresponding trust boundaries. Other HTML sinks include generated pagination labels and 2FA QR rendering; their reviewed sources are framework-generated. |
| Request forgery and session | Active JSON routes inherit web middleware; no custom CSRF bypass was found in bootstrap. HTTP-only and SameSite Lax are config defaults. Secure cookies, TLS, trust proxies and deployed CORS/headers are unverified. Fortify includes login and 2FA limiters. Password hashes use Laravel casts. Password policy and production session settings require an environment review. |
| Files and outbound requests | Local public disk and upload MIME rules are present. Filename trust and importer network boundaries need correction. No RCE was verified. |
| Privacy and abuse | Guest email and IP are persisted for moderation. Data retention, masking and cookie/PII handling need owner and deployment validation. Row values and local environment secrets were excluded. |
| Dependencies, webhooks and crypto | Advisory verification was blocked. No active webhook handler was identified in the checked route files. Framework crypto is configured through application keys and framework facilities. Key custody and rotation remain unassessed. |

## Findings
<a id="sec-01"></a>

### SEC-01 External admin credential committed

**Category** Security · **Severity** Critical · **Confidence** High · **Verification** Static confirmed

**Affected code** `app/Console/Commands/ScrapeTejyugAdmin.php:25-27,92-106`

**Existing implementation** A literal PASSWORD constant is passed in the admin login request. Values withheld.

**Root cause** A migration tool embeds a reusable credential in its source.

**Impact** Potential unauthorized access to the upstream admin account if the credential remains valid. Rotation status is unknown.

**Recommended fix** Rotate and invalidate upstream credentials and sessions. Review upstream access logs and repository exposure.

**Proposed implementation** Read the importer credential from a dedicated service config backed by the secret store. Fail before network access when absent. Retire the command if migration is complete.

**Estimated effort** 0.5–1 day

**Regression risks** Import automation may depend on the existing credential.

**Verification** Confirm rotation with the owner. Run source/history secret scanning with redacted output and exercise configuration with a stubbed upstream.

<a id="sec-02"></a>

### SEC-02 Global editorial dashboard lacks role authorization

**Category** Security · **Severity** High · **Confidence** High · **Verification** Static confirmed

**Affected code** `routes/web.php:23-99`, `app/Actions/Fortify/CreateNewUser.php:20-32`, `config/fortify.php:147`

**Existing implementation** Route::middleware(['auth', 'verified']) wraps a response containing pending stories, comments and activity.

**Root cause** The default Fortify destination and staff dashboard share an authorization boundary.

**Impact** Registered readers can receive internal editorial and moderation data. Email verification alone would still be insufficient.

**Recommended fix** Gate editorial metrics by role or explicit ability and provide an appropriate account landing page.

**Proposed implementation** Add a policy-backed dashboard ability at the route and align Fortify redirects and sidebar links with the reader, reporter and staff destinations.

**Estimated effort** 1–2 days

**Regression risks** Existing auth redirects and reporter workflows may assume the global dashboard.

**Verification** Assert ordinary account responses omit editorial data and authorized staff retain access.

<a id="sec-03"></a>

### SEC-03 Verification and inactive status do not enforce staff access

**Category** Security · **Severity** High · **Confidence** High · **Verification** Static confirmed

**Affected code** `app/Models/User.php:18,169-171`, `app/Providers/FortifyServiceProvider.php:29-37`, `routes/web.php:110`, `vendor/laravel/framework/src/Illuminate/Auth/Middleware/EnsureEmailIsVerified.php:30-37`

**Existing implementation** class User extends Authenticatable. isActive() returns the status. The stock verification middleware checks the MustVerifyEmail contract.

**Root cause** Account states exist without a corresponding enforcement path.

**Impact** Unverified access survives verified middleware. Deactivated accounts can retain application access, including privileged sessions.

**Recommended fix** Enforce verification and active status at login and on existing authenticated requests. Establish a migration plan for staff whose verification status is null.

**Proposed implementation** Implement the verification contract, add shared active-account middleware and reject inactive identities in Fortify authentication. Revoke remember tokens and sessions as part of deactivation where supported.

**Estimated effort** 2–3 days

**Regression risks** Imported accounts, 2FA, remembered sessions and email delivery can affect rollout.

**Verification** Verify intended registration, email-change, 2FA, deactivation and existing-session behavior across roles.

<a id="sec-04"></a>

### SEC-04 Search interprets article text as HTML

**Category** Security · **Severity** High · **Confidence** High · **Verification** Static confirmed

**Affected code** `resources/js/pages/public/Search.tsx:22-27,57-64`, `app/Http/Controllers/ArticleController.php:575-585`

**Existing implementation** dangerouslySetInnerHTML receives highlightText(article.title, query) and the same for excerpt.

**Root cause** Regex escaping applies to the keyword only. Article text is interpolated into rendered HTML.

**Impact** Stored editorial or imported text can cross the browser HTML trust boundary. Runtime exploitation was not tested.

**Recommended fix** Render highlights as React text and mark nodes.

**Proposed implementation** Use the escaped keyword regex to split text into segments. Render matched segments inside React mark elements and all other segments as text children.

**Estimated effort** 0.5–1 day

**Regression risks** Highlighting may change for Unicode case matches or duplicate segments.

**Verification** Use harmless markup-shaped fixture text and assert it remains text while real matches render as mark nodes.

<a id="sec-05"></a>

### SEC-05 Public uploads use client-chosen extensions

**Category** Security · **Severity** High · **Confidence** High · **Verification** Static confirmed. Execution impact deployment-dependent

**Affected code** `app/Http/Controllers/EditorImageController.php:19-35`, `app/Http/Controllers/Admin/MediaController.php:36-64`, `routes/web.php:160-173`, `config/filesystems.php:41-46,77`

**Existing implementation** $ext = strtolower($file->getClientOriginalExtension()); supplies the suffix for storeAs on the public disk.

**Root cause** Content validation and storage naming derive from different trust sources. Editor upload also lacks an editorial capability gate.

**Impact** Misnamed public files and uncontrolled uploads. Server interpretation depends on the web-server media handler configuration.

**Recommended fix** Derive suffixes from trusted content type, gate uploads by ability and make media serving non-executable.

**Proposed implementation** Map approved inspected MIME values to fixed suffixes, use generated basenames and configure static-only media serving. Preserve existing media URLs during cleanup.

**Estimated effort** 1–2 days

**Regression risks** Existing clients and media formats need compatibility review.

**Verification** Verify approved formats retain usable URLs, role restrictions hold and generated filenames use canonical suffixes.

<a id="sec-06"></a>

### SEC-06 Image import lacks destination and transfer controls

**Category** Security · **Severity** High · **Confidence** High · **Verification** Static confirmed. Reachability depends on command use

**Affected code** `app/Console/Commands/DownloadArticleImages.php:39-78,94-115`, `app/Http/Controllers/ArticleController.php:228,345,597-608`

**Existing implementation** A stored URL flows through FILTER_VALIDATE_URL into Http::pool with HTTP(S) redirects.

**Root cause** URL syntax checks do not enforce egress destinations or cap the streamed response size.

**Impact** If the command processes untrusted stored URLs, server-side requests can cross network boundaries and fill temporary storage.

**Recommended fix** Restrict the importer to known media origins and enforce outbound network and transfer limits.

**Proposed implementation** Use an allowlisted fetch service with bounded streaming, reject unexpected redirects and enforce network-level egress controls for importer workers.

**Estimated effort** 2–3 days

**Regression risks** Some archived images may come from hosts outside the allowlist.

**Verification** Use fake transport and controlled vendor fixtures to confirm allowed origins and transfer limits. Review the worker egress policy.

<a id="sec-07"></a>

### SEC-07 Legacy imports bypass the rich HTML trust boundary

**Category** Security · **Severity** High · **Confidence** High · **Verification** Static confirmed for import paths. Existing content unverified

**Affected code** `app/Console/Commands/ScrapeTejyug.php:151-165`, `app/Console/Commands/ScrapeTejyugAdmin.php:225-243`, `database/seeders/SqliteImportSeeder.php:169-184,265-276`, `resources/js/pages/public/ArticleShow.tsx:240`, `resources/js/pages/public/PageShow.tsx:164`

**Existing implementation** Importers assign imported content directly. Public pages render stored HTML.

**Root cause** Sanitation lives in selected editor controller paths and is not shared by the import writers.

**Impact** Legacy article or page markup can contain unsafe active content. Existing row contents were deliberately excluded from inspection.

**Recommended fix** Apply the same sanitation policy to every write path and introduce a compatibility-tested cleanup for historical HTML.

**Proposed implementation** Route imported body HTML through HtmlSanitizer::clean before persistence. Dry-run an idempotent backfill on approved copies and review formatting differences before rollout.

**Estimated effort** 2–4 days

**Regression risks** Legitimate legacy embeds and editor markup could be removed.

**Verification** Use harmless legacy markup fixtures and verify approved rendering, rejected elements and repeatable backfills.

<a id="sec-08"></a>

### SEC-08 Media listing and public write endpoints lack appropriate access and abuse controls

**Category** Security · **Severity** High · **Confidence** High · **Verification** Static confirmed for routes. Intended media visibility unverified

**Affected code** `routes/web.php:232,235-237`, `routes/PublicFrontend.php:19`, `app/Http/Controllers/Api/MediaController.php:17-32`, `app/Http/Controllers/CommentController.php:12-45`

**Existing implementation** Media listing requires auth only. Public comment submission lacks an explicit throttle and persists guest metadata.

**Root cause** The editor picker endpoint and public write routes rely on generic web middleware.

**Impact** Readers can list editorial media metadata. Repeated public comment submissions increase moderation load and data retention exposure.

**Recommended fix** Gate media listing by editorial permission and apply named per-identity/IP comment limits.

**Proposed implementation** Use a viewMedia policy and a named comment limiter with trusted proxy settings. Keep guest comments and approved moderation rules intact.

**Estimated effort** 1–2 days

**Regression risks** Editorial picker and shared-network guest submissions need coverage.

**Verification** Check reader and editor access, expected rate-limit response and preservation of legitimate guest submissions.

<a id="sec-09"></a>

### SEC-09 Repository tracks a 75,546,624-byte database

**Category** Security · **Severity** High · **Confidence** High · **Verification** Schema confirmed. Data contents and exposure unverified

**Affected code** `database/database.sqlite`, `.gitignore`, `database/seeders/SqliteImportSeeder.php:14-23`

**Existing implementation** SQLite schema contains users, sessions and comments with credential and personal-data fields. No row-level data was inspected.

**Root cause** The bundled database conflates an import snapshot and distributable source artifact.

**Impact** Repository readers may receive sensitive records if populated. Binary history also complicates data retention and reproducible deployment.

**Recommended fix** Classify the snapshot with its owner in a restricted environment, move necessary data to protected storage and distribute synthetic fixtures.

**Proposed implementation** Remove the tracked DB through an approved repository change, ignore database artifacts, provision fresh DBs from migrations and consider approved history cleanup after evidence retention and rotation decisions.

**Estimated effort** 1–3 days

**Regression risks** Local bootstrap and legacy import scripts may depend on the file.

**Verification** Verify clean-install fixtures and artifact exclusions. Obtain a documented data classification and handling decision.

## Proposed search rendering for SEC-04

Use a literal regex built from the escaped search term already present in Search.tsx. The single capturing group produces alternating unmatched and matched segments. React escapes each segment as a text child.

```tsx
function highlightText(text: string, keyword: string): React.ReactNode {
    if (!keyword.trim()) return text;

    const escaped = keyword.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
    return text.split(new RegExp(`(${escaped})`, 'ig')).map((part, index) =>
        index % 2 === 1 ? <mark key={index}>{part}</mark> : part,
    );
}
```

Use the function as the heading or paragraph child and remove the HTML sink from those two render sites.
