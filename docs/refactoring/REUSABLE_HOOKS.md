# Reusable hooks

## usePageSelection

**Location** resources/js/hooks/use-page-selection.ts

Use with a readonly array of rows that have numeric IDs. The hook owns an ordered array of selected IDs and supplies allSelected, toggleSelect, toggleSelectAll and clearSelection. It starts with an empty selection. Toggle-all keeps the existing users and advertisements behavior of replacing the selection with current-page IDs, or clearing it when allSelected is true.

```tsx
const { selected, allSelected, toggleSelectAll, toggleSelect, clearSelection } =
    usePageSelection(users.data);
```

Call clearSelection after an action when the owning page previously cleared its selection. A data change does not automatically discard IDs. To preserve the current contract, allSelected compares the selected count and the non-empty row count, rather than checking every visible ID. An automatic reset or membership check would change behavior and needs a separate decision. The categories, comments and article lists retain their own selection logic because their tree, filtering or empty-page semantics differ.

A focused test double exercised row toggling, page toggle-all, clearing and the matching-length compatibility case. It did not replace a browser interaction test.
