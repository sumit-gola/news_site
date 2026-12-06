# Backend architecture

Laravel continues to own routing, request validation, Fortify authentication, policies, and Eloquent persistence. The refactor narrows the responsibilities of article and category HTTP methods by placing their shared, domain-specific operations in private controller methods.

| Area | Responsibility after refactoring |
|---|---|
| ArticleController store and update | Authorize the operation, call articleRules, then perform the same format conversion, sanitation, image handling, writes, relation sync and redirect as before. |
| ArticleController index and adminIndex | Apply caller-specific role visibility or the admin gate, call applyListingFilters for common search/taxonomy constraints, add admin dates when applicable and call listingSummary. The list status filter, eager loading, sort, pagination and response prop shapes stay with the callers. |
| CategoryController store and update | Authorize, validate using categoryRules, then enforce the existing parent and descendant rules before persistence. |
| Public controllers, jobs, commands and media | Existing behavior and runtime entry points continue to use their own contracts. The approved consolidation did not require a shared workflow or API layer. |

Article search continues to group title and excerpt conditions and retains the original search trimming and wildcard matching. Summary counts clone the base builder for each aggregate. The active list status filter therefore has no effect on the summary. Reporter/manager visibility remains in the management route, while the admin listing retains its date filters and selectable sort.

## Validation and authorization

The Article slug rule excludes the bound record only on edit. Markdown format remains a create-only field. Category rules retain the original unique strings and all context-specific hierarchy checks. Request order, error format, persistence, and transaction scope remain in the existing methods. Independent contract tests for role-filter results and database behavior are still needed once the application can boot on PHP 8.4.

See [REUSABLE_SERVICES.md](REUSABLE_SERVICES.md) for the helper contracts and example usage.
