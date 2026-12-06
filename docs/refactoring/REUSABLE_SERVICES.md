# Reusable backend operations

This change shares operations inside their existing controllers. There is no new service container binding, public service interface or external dependency. Existing shared services such as HtmlSanitizer remain the workflow's integration points.

| Operation | Inputs and return | Errors and side effects |
|---|---|---|
| ArticleController articleRules | Optional Article; ordered Laravel rules array. | Builds a unique rule scoped to that record on edit. The method performs no database write; Laravel evaluates validation when the caller invokes Request::validate. |
| CategoryController categoryRules | Optional Category; ordered Laravel rules array. | Builds the same unique rule strings used previously. The calling method retains validation errors and hierarchy enforcement. |
| ArticleController applyListingFilters | Eloquent Builder and Request; returns the same builder with common filters. | Adds grouped predicates and relationship conditions. It does not execute the listing or alter caller-specific role, date or status behavior. |
| ArticleController listingSummary | Scoped Builder; returns total, draft, pending, published and rejected counts. | Executes five count queries against clones. Query exceptions propagate as before. The input builder is not mutated. |

Example internal use in article listings:

```php
$this->applyListingFilters($query, $request);
$summary = $this->listingSummary($query);
```

The caller owns visibility, timing of filters, and serialization. This helper layout can be moved to a dedicated query class if a separate genuine consumer needs the same scopes and response semantics.
