# Code quality and maintainability

The main concentration of change risk is the article controller and create/edit form pair. Both frontend forms model similar metadata, media, summary and editor behavior, while the backend has distinct create/edit preview behavior and duplicate transition logic. Reuse shared field contracts and helpers only after comparing differences such as replacing versus preserving media. Avoid extracting design-system primitives merely because feature pages are large.

The UI uses reusable Radix-based components, Tailwind, React hooks, browser observer cleanup in AdRenderer and key listener cleanup in PublicHeader. Loading and empty states exist in several public components. Media and ads use separate request conventions and some failure paths are silent. Browser support, responsive behavior and WCAG conformance require browser checks. Start with modal keyboard flow, form accessible names/error relationships, focus on validation errors, screen-reader loading states and media descriptions.

The lockfiles and installed samples show React 19.2.4, Inertia React 2.3.18, TypeScript 5.9.3, Vite 7.3.1, CKEditor 47.6.1 and Axios 1.14.0. Composer lock lists 84 runtime and 48 dev packages, with 132 installed entries. npm lock has 768 dependency locations. Broad package age, complete license disposition and dead dependency classification are unverified. Compare actual import/build graph before removing packages. CKEditor license requirements come from its publisher. [CKEditor licensing options](https://ckeditor.com/legal/ckeditor-licensing-options/)

## Findings
<a id="fe-01"></a>

### FE-01 Ad UI assumes browser globals and incomplete modal behavior

**Category** Frontend · **Severity** Medium · **Confidence** High · **Verification** Static confirmed. SSR runtime unverified

**Affected code** `resources/js/components/ads/useAds.ts:8-12,35-59`, `resources/js/components/ads/AdPopup.tsx:38-55`, `resources/js/ssr.tsx:1-26`, `vite.config.ts:11`

**Existing implementation** useState<DeviceType>(detectDevice) reads window during render. Popup declares a dialog with aria-modal.

**Root cause** Device detection and popup behavior are implemented outside SSR-safe and accessible primitives.

**Impact** SSR can fail when mounting ad hooks. Keyboard focus can leave or fail to return from the modal.

**Recommended fix** Initialize a render-safe device state and use an accessible dialog primitive.

**Proposed implementation** Determine viewport after mount using matchMedia with listener cleanup. Abort superseded ad requests. Use existing dialog controls for focus trap, Escape and restoration.

**Estimated effort** 2–3 days

**Regression risks** Device-targeted impressions and first-render ad behavior can shift.

**Verification** Run server-render/hydration smoke tests and keyboard navigation on desktop and mobile.

<a id="fe-02"></a>

### FE-02 TypeScript and ESLint checks fail

**Category** Frontend · **Severity** Medium · **Confidence** High · **Verification** Tool verified

**Affected code** `resources/js/pages/articles/Create.tsx:433,451`, `resources/js/components/media/MediaPickerModal.tsx:123`, `resources/js/components/ui/command.tsx:51`, `resources/js/components/ads/AdRenderer.tsx:73`, `eslint.config.js`

**Existing implementation** Type errors include nullable React refs and incompatible component props. ESLint emitted 787 errors and 10 warnings.

**Root cause** Shared UI contracts and feature implementations drifted while workflows used auto-fixing commands.

**Impact** Broken type boundaries and broad lint debt make regressions harder to isolate.

**Recommended fix** Fix functional type mismatches first and stage style cleanup by module.

**Proposed implementation** Accept a nullable HTMLInputElement ref at the ref consumer, align Tabs/Dialog props with their components, remove unsupported video loading and configure Node globals for scripts. Make non-mutating checks required.

**Estimated effort** 2–5 days

**Regression risks** Component API fixes affect existing callers.

**Verification** Run tsc --noEmit and eslint with zero errors, then smoke-test CMS editor and media workflows.

<a id="dep-02"></a>

### DEP-02 CKEditor distribution basis requires confirmation

**Category** Dependencies · **Severity** Medium · **Confidence** High · **Verification** Configuration confirmed. License status unverified

**Affected code** `resources/js/components/article-summary-editor.tsx:22`, `resources/js/components/rich-text-editor-client.tsx:169`, `resources/js/components/rich-text-editor.tsx:209`, `composer.json:10`

**Existing implementation** The frontend sets licenseKey to GPL in three editors. The starter Composer manifest declares MIT.

**Root cause** The deployed application license basis is absent from reviewed repository documentation.

**Impact** Release distribution may need a documented GPL-compliant or commercial license basis.

**Recommended fix** Confirm licensing with the owner before distribution and keep the editor feature set intact.

**Proposed implementation** Record the approved licensing basis and centralize the editor licensing option with an environment-specific authorized value where applicable.

**Estimated effort** 0.5–2 days plus owner review

**Regression risks** A mismatched key or distribution can disable authoring.

**Verification** Confirm the license basis and exercise all editor entry points in the release build.

<a id="debt-01"></a>

### DEBT-01 Rich excerpt schema is disconnected from article workflow

**Category** Maintainability · **Severity** Low · **Confidence** High · **Verification** Static confirmed

**Affected code** `database/migrations/2026_12_06_000001_add_excerpt_html_to_articles_table.php:12`, `app/Http/Controllers/ArticleController.php:570-585`, `resources/js/pages/articles/Create.tsx:114`

**Existing implementation** excerpt_html is added by migration. Repository search found no reader or writer beyond the migration.

**Root cause** The schema arrived ahead of an end-to-end feature contract.

**Impact** The extra field offers no current behavior and can lead to divergent excerpt handling if later wired inconsistently.

**Recommended fix** Confirm article summary requirements before adding write or render paths.

**Proposed implementation** If required, keep excerpt as plain text for snippets while sanitizing and storing excerpt_html for explicitly approved display. If abandoned, retire it in a forward migration after checking deployments.

**Estimated effort** 1–2 days

**Regression risks** Existing excerpts and search cards must retain identical text behavior.

**Verification** Check create, edit and display with existing rows and new summaries, and verify downgrade behavior in fixtures.

<a id="debt-02"></a>

### DEBT-02 Category fixture seeder does not parse

**Category** Maintainability · **Severity** Medium · **Confidence** High · **Verification** Tool verified

**Affected code** `database/seeders/CategorySeeder.php:142`

**Existing implementation** The source contains a malformed block on line 142. php -l reports an unmatched closing brace.

**Root cause** The seeder source is corrupted and the default seeder does not exercise it.

**Impact** Explicit category fixture seeding fails before any seeder code can run.

**Recommended fix** Restore the intended fixture from reviewed history or retire the obsolete seeder after confirming usage.

**Proposed implementation** Recover the category definitions into a valid PHP class using the current Category model. Use stable slugs and idempotent relationships if repeated fixture runs are supported.

**Estimated effort** 0.5–1 day

**Regression risks** Restored fixture slugs and hierarchy may overlap with other sample seeders.

**Verification** Require php -l and run the fixture seeder twice against an isolated disposable database if it is retained.
