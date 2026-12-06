# Laravel and React refactoring plan

## Scope and approval

Discovery snapshot is ed31dfb on main. The plan was approved and implemented as documented in [REFACTORING_REPORT.md](REFACTORING_REPORT.md). Keep route names, HTTP responses, Inertia prop shapes, database schemas, authorization order, existing validation rules, and visual behavior stable. The migration paths from the earlier audit remain separate work.

## Current architecture

The application is a Laravel monolith with Fortify authentication, role/permission middleware, Eloquent models and policies, and an Inertia React/TypeScript frontend. The browser and SSR resolve pages by name through Vite. Wayfinder generates route bindings. Tailwind and Shadcn-style primitives already supply the UI foundation. Use those boundaries for the refactor.

Discovery indexed 318 tracked paths and sampled runtime edges from bootstrap, routes, controllers, model scopes, policies, providers, jobs, commands, migrations, tests, manifests, and frontend pages, layouts, hooks and UI libraries. The [application audit](../../audit/AUDIT_REPORT.md) provides the wider architecture and production inventory. The [cleanup report](../../CODE_CLEANUP_REPORT.md) records removed and retained modules at this snapshot.

## Proposed execution

| Phase | Files and consumers | Proposed change and benefit | Regression risks and checks |
|---|---|---|---|
| 1. Backend validation | app/Http/Controllers/ArticleController.php store/update; CategoryController.php store/update | Extract one private rule definition per domain, following PageController and admin AdvertisementController. Keep unique slug rules and create-only Markdown explicit. This eliminates duplicate constraints without adding another request layer. | Compare each old/new rule array, field ordering, and error shape. Authorization stays ahead of validation. Preserve category hierarchy checks and omitted versus null inputs. |
| 2. Editorial listing queries | ArticleController index/adminIndex; existing Article scopes | Extract shared editorial filters and summary counts into focused helpers. Use existing byAuthor or equivalent scopes only after matching semantics. Keep role scoping, admin date filters, status application, sorting and pagination explicit in the callers. | Counts currently precede the list status filter. Preserve wildcard semantics, date and status ordering, eager loads, distinct authors/categories and pagination defaults. Compare Laravel query bindings and Inertia props using fixtures. |
| 3. Public pagination | resources/js/pages/public/Category.tsx, Author.tsx and NewsIndex.tsx | Extract a shared public pagination component accepting the existing paginator data or its links and page count. It will use Inertia Link and the current Tailwind classes. | Verify single page, current page, null URLs, ellipsis, entity labels and dark mode. Author disabled controls have a different corner-radius class and must retain that appearance; Search has a different layout and stays separate unless an equivalent composition can be shown. Compare server-rendered markup for representative links. |
| 4. Article and category UI | resources/js/pages/articles/Create.tsx and Edit.tsx; resources/js/pages/categories/Index.tsx | Share the common article form type and proven identical pieces such as metadata fields where their JSX and controls match. Reuse a narrowly scoped slug helper only if create-only map behavior can be preserved explicitly. Split the existing category combobox and its tree construction into a category feature component, preserving its props and behavior. | Markdown create and HTML edit use different submission and preview contracts. Preserve existing media on edit, category hierarchy depth/filtering, keyboard behavior, draft defaults and request payloads. Create map has 76 entries and edit has 74. Compare a corpus of English, Hindi and empty strings against both originals. |
| 5. Scoped reuse follow-up | Admin article/comment/advertisement/user lists, existing hooks and request helpers | Evaluate one small reusable selection hook only across consumers with equivalent toggle/reset semantics. Consider composable table feedback only where markup and inputs agree. Keep columns, permission gates and action forms local. | Compare selection across filters and pages and after each bulk action. A same-length selection is currently treated differently across some pages. Defer mismatched cases. |
| 6. Validation and documentation | docs/refactoring, app and frontend tests | Document only significant implemented components and helpers/services. Deliver all eight requested documents, with before/after code, measured counts, test results and remaining risks. | Run focused equivalence checks after each phase, then lint, TypeScript, Pest, production build and route/browser smoke tests wherever supported. Check the final diff for accidental API, schema and workflow changes. |

A dedicated service or action is warranted only if more than one consumer has the same domain behavior. Page and advertisement validation already use shared local methods. The HTTP/CLI integration and publishing state boundaries need separate contract evidence before any broader extraction.

## Verification baseline

- TypeScript exits 2 with 15 diagnostics. ESLint reports 735 errors and 10 warnings.
- Pest exits before running tests on PHP 8.2.36 because the installed Composer dependencies require PHP 8.4 or newer.
- The production Vite build fails in Wayfinder for the same PHP platform check before transforming any modules. No fresh bundle or runtime performance measurement exists.
- Use the existing package lockfiles, framework tests and local tools. If the PHP runtime remains unavailable, verify what can be checked independently and report blocked end-to-end checks. Worktree source was clean at discovery. No behavioral code has been changed during planning.

## Owner decisions for later phases

Publishing transitions, filesystem compensation, review/bulk state rules, renderer text parsing, role checks, abandoned jobs, and deployed API responses are outside the first-pass consolidation. Review each with its own tests and sign-off if preserving behavior is uncertain. In particular, article approval has route-specific checks and side effects, while scrapers write imported data and run under operational constraints different from editor requests.
