# Reusable components

## PublicPagination

**Location** resources/js/components/public/PublicPagination.tsx

Renders compact Laravel pagination links using Inertia Link. Pass data with last_page and links. A single-page result renders nothing. The optional roundedDisabled flag defaults to true. Author sets it to false for its existing unrounded disabled controls. Current link style and null-link placeholders use the same labels and CSS classes as before.

```tsx
<PublicPagination data={articles} />
<PublicPagination data={articles} roundedDisabled={false} />
```

Enabled links are keyboard navigable. Disabled controls remain spans. This component accepts Laravel-generated labels, including entity-bearing strings. It should receive trusted paginator labels and preserves the existing markup. Search and admin layouts keep their own controls. Existing accessibility limitations include no dedicated navigation landmark or current-page announcement in this compact variant.

## ArticleSeoFields

**Location** resources/js/features/articles/ArticleSeoFields.tsx

Accepts data with the five string values meta_title, meta_keywords, meta_description, og_image and canonical_url. onChange receives the field name and new string value. The panel starts closed, shows Filled when the title or description is populated, and preserves limits, placeholders and layout. All fields remain controlled by the parent Inertia form.

```tsx
<ArticleSeoFields data={data} onChange={setData} />
```

The disclosure uses the existing keyboard-operable button and the fields use the existing UI primitives. Label semantics match the prior markup. The component does not submit the form, auto-fill metadata or perform server validation.

## CategoryCombobox

**Location** resources/js/features/categories/CategoryCombobox.tsx

Accepts options as a flat Category array, value as a category ID string, and onChange as a string callback. The empty value represents a top-level category. Optional excludeId filters the supplied ID and error displays the provided message. Neither optional prop has a preset. It retains the searchable popover, tree order, breadcrumb, depth styles and inactive indicators.

```tsx
<CategoryCombobox
    options={parentOptions}
    value={data.parent_id}
    onChange={(value) => setData('parent_id', value)}
    error={errors.parent_id}
/>
```

The popover retains its combobox role, expanded state, and existing Command keyboard behavior. Callers provide a valid tree and exclude descendants where required. Server-side hierarchy validation stays authoritative. This is a feature module rather than a generic tree selector.
