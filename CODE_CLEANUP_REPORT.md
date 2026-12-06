# Code cleanup report

## Executive summary

Applied approved priorities 1–4 against commit afb3254. The discovery inventory covered 331 tracked files, including 291 source and configuration files scanned for references. It checked Laravel routing and package/CLI entry points, Inertia page resolution, frontend import edges, and build and dependency configuration. Reference scanning provides repository evidence. External schedules, consumers, deployment overrides and queued payloads remain unverified.

- Modified 22 existing files, removed 14 React module files and added this report.
- Deleted 1,345 source lines and added 17, a net reduction of 1,328. The count includes blank lines and comments in tracked PHP, JS, TS, JSX/TSX where applicable, and CSS sources. Manifest changes are excluded.
- Removed four standalone function declarations and 33 named function declarations inside deleted modules. The latter includes component declarations. Removed 14 component, layout and page modules, some of which exported multiple components.
- Removed three direct npm dependency declarations. All three packages remain transitively required by the active Radix umbrella package. The lockfile contains the same package versions and locations.
- Consolidated zero duplicate implementations. Candidates with distinct rendering, validation or workflow behavior were retained.

## Removed code

### Local symbols

The Safe removals below were flagged by ESLint or found during the Pest reference check. Source review confirmed that removal preserves the affected call, rendering or iteration behavior. After cleanup, the repository-wide ESLint unused-variable rule reported zero findings. The TypeScript check reported the same remaining diagnostics with expected line shifts, minus the two diagnostics in the deleted admin pages index.

| Path | Removed symbols | Reason and verification |
|---|---|---|
| resources/js/components/app-sidebar.tsx | SidebarSeparator, navItemCls | Unused import and private class-name helper. Sidebar call sites never used the helper. |
| resources/js/components/media/MediaPickerModal.tsx | X | Icon not used in the JSX. |
| resources/js/pages/admin/advertisements/index.tsx | Badge | Unused UI import. |
| resources/js/pages/admin/comments/Dashboard.tsx | Zap, Activity, Badge, CardContent | Unused icon and UI imports. |
| resources/js/pages/admin/media/Index.tsx | Badge, formatDate | Unused import and date formatter. Existing date rendering remains in place. |
| resources/js/pages/admin/menus/index.tsx | ChevronDown | Unused icon import. |
| resources/js/pages/admin/newsletter/index.tsx | Link | Unused Inertia import. Existing anchor and router calls remain. |
| resources/js/pages/admin/roles/index.tsx | Badge, activeTab, setActiveTab, group | Unused import and local state. The permissions table now reads values in the same enumeration order. |
| resources/js/pages/admin/settings/index.tsx | router, SettingsForm | Unused import and private form wrapper. The rendered settings forms remain. |
| resources/js/pages/admin/users/index.tsx | Badge, Select | Unused UI imports. |
| resources/js/pages/categories/Index.tsx | CommandEmpty | Unused UI import. Existing command menu remains. |
| resources/js/pages/dashboard.tsx | Badge, CardContent, CardHeader, CardTitle | Unused UI imports. Retained Card. |
| resources/js/pages/pages/Index.tsx | Badge | Unused UI import. |
| resources/js/pages/public/ArticleShow.tsx | primaryCategoryId | Unused local property read. The category rendering path remains. |
| resources/js/pages/public/Category.tsx | i in two article callbacks | Neither callback reads its index. Item identifiers still supply the keys. |
| resources/js/pages/public/Home.tsx | useRef, index in the latest-stories callback | Unused hook import and callback parameter. |
| resources/js/pages/public/NewsIndex.tsx | i in the article callback | Unused index. Item identifiers still supply the keys. |
| resources/js/pages/public/Search.tsx | Pagination query prop and its sole caller argument | Pagination uses server-provided link URLs. Search highlighting still receives the query independently. |
| resources/js/pages/public/Tag.tsx | index in the article callback | Unused index. Item identifiers still supply the keys. |
| tests/Pest.php | something and its scaffold comment | Empty sample helper. Repository search found no calls. PHP syntax check passed. |

### Modules and package declarations

All removals below are Low risk. Repository scans found no surviving references to the removed paths. The SSR and client entry points discover only page modules via their Inertia page globs, and the Blade layout selects its page from the server-supplied component name. TypeScript found no unresolved imports after removal. Runtime verification remains blocked as shown below.

| Path | Removed symbols or module | Evidence |
|---|---|---|
| resources/js/components/article-summary-editor.tsx | ArticleSummaryEditor, summaryFromPlainText, summaryLimit and internal helpers | No incoming references. The article editor's active form path does not import this module. |
| resources/js/components/nav-main.tsx | NavMain | No incoming references. Sidebar navigation remains in app-sidebar. |
| resources/js/components/rich-text-editor-client.tsx | RichTextEditor alternative and internal configuration/helpers | No incoming references. The imported rich-text-editor module remains. |
| resources/js/components/ui/accordion.tsx | Accordion, AccordionItem, AccordionTrigger, AccordionContent | No incoming references to the wrapper. |
| resources/js/components/ui/alert-dialog.tsx | AlertDialog wrapper and variants | No incoming references. Existing dialog implementations remain. |
| resources/js/components/ui/icon.tsx | Icon | No incoming references. Existing renderers use their own icon imports. |
| resources/js/components/ui/placeholder-pattern.tsx | PlaceholderPattern | No incoming references from pages or layouts. |
| resources/js/components/ui/toggle-group.tsx | ToggleGroup, ToggleGroupItem | No incoming references to the wrapper. |
| resources/js/layouts/app/app-header-layout.tsx | AppHeaderLayout alternative | No incoming references. The active app layout imports app-sidebar-layout. |
| resources/js/layouts/auth/auth-card-layout.tsx | AuthCardLayout alternative | No incoming references. The active auth layout imports auth-simple-layout. |
| resources/js/layouts/auth/auth-split-layout.tsx | AuthSplitLayout alternative | No incoming references. The active auth layout imports auth-simple-layout. |
| resources/js/pages/admin/pages/create.tsx | CreatePage | No registered route or PHP Inertia response names this module. PageController uses pages/Create. |
| resources/js/pages/admin/pages/edit.tsx | EditPage | No registered route or PHP Inertia response names this module. PageController uses pages/Edit. |
| resources/js/pages/admin/pages/index.tsx | PagesIndex | No registered route or PHP Inertia response names this module. PageController uses pages/Index. |
| package.json, package-lock.json | Direct @radix-ui/react-accordion, @radix-ui/react-alert-dialog and @radix-ui/react-toggle-group declarations | Each had a sole direct import in a removed wrapper. Offline npm uninstall updated the manifest and root lock metadata. The packages are still transitive dependencies, so package count and installed versions did not change. |

## Before and after comparison

| Metric | Before | After | Change |
|---|---:|---:|---|
| Repository files, including pending report | 331 | 318 | 14 files removed and 1 report added |
| Tracked source lines on disk | 37,688 | 36,360 | −1,328 net |
| Direct npm dependencies, including dev | 57 | 54 | −3 direct declarations |
| npm lock dependency locations | 768 | 768 | No change |
| Frontend bundle size | Unmeasured | Unmeasured | Both builds stopped in Wayfinder before Vite transformed any modules |
| ESLint errors | 786 | 735 | −51 |
| ESLint warnings | 10 | 10 | No change |
| ESLint unused-variable diagnostics | 33 | 0 | −33 |
| TypeScript diagnostics | 17 | 15 | −2 from the deleted obsolete pages index |
| Passing tests | 0 executed | 0 executed | Pest stopped during bootstrap |
| Failing tests | Unavailable | Unavailable | No test assertions executed |

Both production build attempts used temporary output paths. Pest and Wayfinder stopped at the same Composer platform check on PHP 8.2.36. The installed lock requires PHP 8.4 or newer. The changed PHP test bootstrap passed syntax checking. Routes, controllers, migrations, public assets and database files have no diff. Static review found that retained CMS pages resolve through the same routes. HTTP and browser smoke tests remain pending, including public navigation and search, auth layouts, CMS page CRUD, media selection and admin role rendering. Run those checks and generate fresh bundle metrics with the supported PHP runtime.

## Remaining cleanup opportunities

| Candidate | Risk | Reason for retention and next verification |
|---|---|---|
| AdBanner, AdInline, AdPopup, AdSlider and their internal dependencies | Medium | The import graph shows a disconnected rendering cluster, but ads remain an active backend feature. Verify intentional placement behavior, current production integration and tracking contracts before deletion. |
| Unrouted Article, Category and Comment JSON controllers and resources | High | Repository bootstrap registers no routes for those classes. Verify deployed route registrations and integration consumers before removing public-shaped interfaces. |
| Newsletter mail/job, publisher job and dormant admin pages | High | No tracked job dispatch or schedule was located. Check scheduler definitions, queued payloads, feature plans and external operators. Admin menus, tags and newsletter pages still have baseline type diagnostics. |
| CategorySeeder and legacy CLI/import commands | Medium | CategorySeeder is malformed and absent from the default seeder. Laravel supports explicit Artisan invocation for seeders and discovers commands. Confirm scripts, task schedules and data migration ownership before retirement. |
| Other starter UI exports and layouts | Medium | Some exports have no observed consumers, but indirect template or generated consumers need broader validation before expanding the approved cleanup. |
| Duplicate dashboard, query, editor or pagination code | Medium | Similar implementations differ in data shapes, permissions or rendering behavior. Compare contracts and add coverage before consolidating any pair. |
| Legacy schema, historical migrations, excerpt_html and tracked SQLite snapshot | Critical | These may have data, deployment and compatibility dependencies. Establish authoritative schemas, deployment history and retention requirements before proposing migrations or artifact removal. |
