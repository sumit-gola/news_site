# Frontend architecture

Inertia page filenames, URLs and prop contracts still define the application surface. Pages own request orchestration, filters, permissions, publish actions and form submission. Shared presentation and feature-specific logic live below that layer.

| Location | Role | Consumers |
|---|---|---|
| resources/js/components/public/PublicPagination.tsx | Common link presentation for compact public paginators. | Author, Category and NewsIndex. |
| resources/js/features/articles/ArticleSeoFields.tsx | Collapsible SEO and Open Graph inputs. | Article create and edit. |
| resources/js/features/articles/article-form.ts | Common form fields and context-specific slug suggestion. | Article create and edit. |
| resources/js/features/categories/CategoryCombobox.tsx | Category tree ordering and selection UI. | Categories index form modal. |
| resources/js/hooks/use-page-selection.ts | Local page-list selection logic. | Admin users and advertisements. |

Article create uses its existing Markdown input and POST. Article edit retains HTML preview, the existing media defaults and method-spoofed update. The shared metadata component receives Inertia's field setter and owns only the expand/collapse state. The category page still owns drag and drop, reorder, hierarchy exclusion and modal orchestration. Search pagination remains page-specific, and the admin tables retain their own columns, actions and filtering layouts.

Dependencies run from pages to their feature modules, shared components and hooks. The new modules use framework packages, UI primitives, types or a neighboring feature utility. They have no imports back into page modules. State remains local with no package changes. See [COMPONENT_LIBRARY.md](COMPONENT_LIBRARY.md) and [REUSABLE_HOOKS.md](REUSABLE_HOOKS.md).
