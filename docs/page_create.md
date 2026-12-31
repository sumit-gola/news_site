Act as a senior Laravel developer, React TypeScript architect,
UI/UX designer, CMS developer, and technical SEO specialist.

I have an existing news website called Tejyug News.

Technology stack:
- Laravel 13
- PHP 8.4
- React
- TypeScript
- Inertia.js
- Tailwind CSS
- shadcn/ui
- MySQL
- Vite
- CKEditor
- Lucide React icons

I want to completely improve the existing Pages CMS feature and
build a modern, professional, responsive custom page builder.

The page builder should provide a visual editing experience inspired
by WordPress Gutenberg, Elementor and Webflow while maintaining the
existing application's design system and architecture.

Administrators must be able to create custom website pages without
writing HTML, CSS or JavaScript.

IMPORTANT REQUIREMENTS

- Inspect the existing project before making changes.
- Implement the actual functionality, not a static UI mockup.
- Preserve existing database records and published pages.
- Preserve the existing pages.seo_meta JSON storage fix.
- Preserve the existing canonical_url column.
- Do not introduce nonexistent database columns.
- Do not modify unrelated article management features.
- Do not change existing article URLs.
- Do not remove existing authentication or permissions.
- Do not reset Git, truncate tables or run destructive migrations.
- Use additive, reversible database migrations where necessary.
- Keep existing rich-text pages fully backward compatible.
- Avoid unnecessary dependencies.
- Use reusable, maintainable components.
- Support Hindi and English content.
- Do not commit changes until requested.

--------------------------------------------------
PHASE 1 — AUDIT AND FIX EXISTING PAGE FUNCTIONALITY
--------------------------------------------------

Inspect:

- app/Http/Controllers/PageController.php
- app/Models/Page.php
- app/Policies/PagePolicy.php
- app/Services/HtmlSanitizer.php
- resources/js/pages/pages/Create.tsx
- resources/js/pages/pages/Edit.tsx
- resources/js/pages/pages/Index.tsx
- resources/js/pages/public/PageShow.tsx
- resources/js/layouts/public-layout.tsx
- resources/views/app.blade.php
- routes/web.php
- routes/PublicFrontend.php
- Existing page migrations
- Existing page feature tests
- Existing media library and editor components

Fix all verified issues before adding advanced functionality.

1. Fix Save Draft and Publish button status handling.
   Submit the selected status explicitly without setTimeout.

2. Fix scheduled publishing.
   Store publication timestamps in UTC.
   Convert browser-local scheduling times correctly.
   Display the administrator's timezone.
   Prevent future-dated pages from becoming accessible early.

3. Add proper page statuses:
   - Draft
   - Scheduled
   - Published
   - Private
   - Trashed

4. Support Hindi and English slugs.

5. Prevent duplicate slugs and invalid URLs.

6. Display all validation errors clearly.

7. Allow incomplete drafts but prevent publishing empty pages.

8. Fix page duplication, editing, publishing and unpublishing.

9. Ensure permission checks are enforced server-side.

10. Keep SEO metadata compatible with the existing database.

11. Ensure editor tabs and non-submit buttons never submit the form.

12. Prevent accidental duplicate submissions.

13. Correct published, scheduled and draft dashboard statistics.

--------------------------------------------------
PHASE 2 — MODERN PAGE BUILDER INTERFACE
--------------------------------------------------

Redesign the page creation and editing interface into a
professional visual page builder.

Use a three-panel desktop layout.

TOP TOOLBAR

- Back to Pages
- Editable page title
- Draft / Scheduled / Published badge
- Undo
- Redo
- Autosave indicator
- Last saved timestamp
- Desktop preview
- Tablet preview
- Mobile preview
- Fullscreen mode
- Preview button
- Save Draft button
- Publish / Update button
- More actions dropdown

LEFT SIDEBAR — BLOCK LIBRARY

- Search blocks
- Content blocks
- Layout blocks
- Media blocks
- Advanced blocks
- Saved sections
- Page templates
- Layers and section navigator
- Collapsible sidebar

CENTER AREA — LIVE PAGE CANVAS

- Real-time page rendering
- Click to select a block
- Drag and drop sections
- Reorder blocks
- Inline text editing where appropriate
- Add section between existing sections
- Duplicate section
- Delete section
- Move section up and down
- Copy and paste section
- Hide section
- Lock section
- Save section as reusable template
- Empty canvas with Add Section and Choose Template actions
- Selected block outline and floating toolbar

RIGHT SIDEBAR — PROPERTIES PANEL

Include two primary tabs:

1. Page Settings
2. Block Settings

The properties panel should dynamically update based on
the currently selected block.

Use responsive drawers on tablets and mobile devices.

--------------------------------------------------
PHASE 3 — DRAG-AND-DROP CONTENT BLOCKS
--------------------------------------------------

Implement a modular block-based architecture.

Use a suitable existing drag-and-drop library or evaluate
@dnd-kit/core and @dnd-kit/sortable.

Provide keyboard-accessible alternatives for drag and drop.

Implement these blocks:

BASIC BLOCKS

- Heading H1 to H6
- Paragraph
- Rich text
- Image
- Button
- Link
- Divider
- Spacer
- Ordered list
- Unordered list
- Blockquote
- Table

LAYOUT BLOCKS

- Container
- Full-width section
- Two-column layout
- Three-column layout
- Four-column layout
- Custom column widths
- Responsive grid
- Image and text section
- Text and image section
- Card grid
- Nested sections with controlled depth

MEDIA BLOCKS

- Single image
- Image gallery
- Image carousel
- YouTube video
- Supported video embeds
- Background image
- Image with caption

ADVANCED BLOCKS

- Hero banner
- Call-to-action section
- FAQ accordion
- Statistics counter
- Team members
- Testimonials
- Features grid
- Icon box
- Contact information
- Contact form with functional backend
- Social profile links
- Newsletter subscription
- Google Maps embed
- Pricing cards
- Timeline
- Mission and vision
- Latest news
- Category-specific news
- Featured articles
- Author listing

CUSTOM HTML BLOCK

- Provide a restricted HTML editor for authorized administrators.
- Support sanitized HTML markup.
- Show a safe live preview.
- Sanitize content on the server.
- Prevent arbitrary JavaScript execution.
- Reject unsafe event handlers and URL protocols.
- Restrict embedded iframe providers.
- Avoid unrestricted global CSS injection.

Every block should have a stable unique identifier, type,
version, content, settings and optional child blocks.

--------------------------------------------------
PHASE 4 — BLOCK CUSTOMIZATION
--------------------------------------------------

Each applicable block must support:

CONTENT

- Text
- Heading level
- Image
- Image alternative text
- Links
- Button label
- Button destination
- Link target
- Text alignment

TYPOGRAPHY

- Font size
- Font weight
- Line height
- Letter spacing
- Text color
- Heading color
- Desktop, tablet and mobile typography

LAYOUT

- Width
- Maximum width
- Height
- Minimum height
- Content alignment
- Vertical alignment
- Horizontal alignment
- Column gap
- Row gap
- Flex direction
- Responsive column stacking

SPACING

- Padding
- Margin
- Individual top, right, bottom and left controls
- Linked and unlinked spacing values
- Responsive spacing settings

BACKGROUND

- Background color
- Background image
- Gradient
- Background position
- Background size
- Background overlay
- Overlay opacity

BORDERS AND EFFECTS

- Border width
- Border style
- Border color
- Border radius
- Box shadow
- Opacity
- Hover effects
- Subtle entrance animations

RESPONSIVE VISIBILITY

- Show on desktop
- Show on tablet
- Show on mobile
- Device-specific settings

Use validated style values and scoped styling.

Do not generate arbitrary Tailwind class names dynamically
when they cannot be discovered during production builds.

--------------------------------------------------
PHASE 5 — PAGE TEMPLATES
--------------------------------------------------

Implement fully functional templates.

1. Default
   - Public header
   - Public footer
   - Standard content container
   - Optional sidebar

2. Full Width
   - Public header
   - Public footer
   - Full-width content
   - No sidebar

3. Landing Page
   - No global header
   - No global footer
   - No sidebar
   - Complete control over page sections

4. Blank Canvas
   - No default page heading
   - No breadcrumbs
   - No automatic content sections

5. Custom Layout
   - Independent visibility settings for each layout element

Create a visual template gallery with preview thumbnails.

Provide starter templates for:

- About Us
- Contact Us
- Privacy Policy
- Terms and Conditions
- Disclaimer
- Editorial Policy
- Corrections Policy
- Advertise With Us
- Careers
- FAQ
- Our Team
- Landing Page

Provide editable example content without inventing business
claims, staff identities, contact details or legal policies.

--------------------------------------------------
PHASE 6 — PAGE SETTINGS
--------------------------------------------------

Include the following controls:

GENERAL

- Page title
- URL slug
- Automatic slug generation
- Full permalink preview
- Copy URL
- Excerpt
- Featured image
- Featured image alternative text
- Page template
- Parent page
- Category
- Sort order

VISIBILITY

- Public
- Private
- Password protected
- Draft
- Scheduled

NAVIGATION

- Show in header
- Show in footer
- Show in mobile menu
- Custom navigation label
- Navigation order
- Parent navigation item
- Open in new tab

DISPLAY SETTINGS

- Show or hide page title
- Show or hide breadcrumbs
- Show or hide featured image
- Show or hide excerpt
- Show or hide header
- Show or hide footer
- Show or hide sidebar
- Show or hide related pages
- Show or hide back-to-home link

IMPORTANT PUBLIC PAGE DESIGN

CMS pages must have a clean, professional appearance.

Hide the following by default on CMS pages:

- Author name
- Author avatar
- Publication date
- Updated date
- View count
- Reading time
- Social sharing buttons
- Article-style metadata
- Comments

Keep news article functionality unchanged.

--------------------------------------------------
PHASE 7 — MEDIA LIBRARY
--------------------------------------------------

Integrate the existing media library.

Allow administrators to:

- Select existing images
- Upload new images
- Drag and drop images
- Search images
- Replace images
- Remove images from blocks
- Edit alternative text
- Edit captions
- Choose image alignment
- Choose image aspect ratio
- Configure object-fit
- Configure image dimensions
- Configure focal point where practical

Optimize image rendering:

- Responsive image sizes
- WebP support where available
- Lazy loading for below-the-fold images
- Eager loading for important hero images
- Explicit image dimensions
- Prevent cumulative layout shifts

Validate uploaded files on the server.

--------------------------------------------------
PHASE 8 — DATABASE AND CONTENT STORAGE
--------------------------------------------------

Design a maintainable database structure.

Inspect the existing schema before creating migrations.

Preserve the existing pages table and SEO metadata.

Consider adding fields where genuinely needed:

- editor_mode
- builder_content JSON
- layout_settings JSON
- parent_id
- navigation_settings JSON
- visibility
- password
- version

Create suitable separate tables for:

- Page revisions
- Page autosaves
- Reusable sections
- Page templates
- Page redirects

Example builder content structure:

{
  "version": 1,
  "blocks": [
    {
      "id": "hero-001",
      "type": "hero",
      "version": 1,
      "content": {
        "heading": "About Tejyug News",
        "description": "Discover our news publication.",
        "image": "/storage/images/about.webp"
      },
      "settings": {
        "backgroundColor": "#ffffff",
        "textColor": "#111827",
        "paddingTop": 60,
        "paddingBottom": 60,
        "alignment": "center"
      },
      "children": []
    }
  ]
}

Requirements:

- Use versioned JSON schemas.
- Validate block types and nested structures server-side.
- Reject unsupported blocks and unsafe settings.
- Enforce reasonable payload, block-count and nesting limits.
- Keep rich-text content backward compatible.
- Do not overwrite existing content during editor conversion.
- Support both Classic Editor and Visual Builder modes.
- Provide an explicit, reversible conversion workflow.
- Preserve SEO metadata during updates.
- Add indexes and foreign keys where appropriate.

--------------------------------------------------
PHASE 9 — AUTOSAVE AND REVISION HISTORY
--------------------------------------------------

Implement database-backed autosave.

- Debounced autosave after editing.
- Periodic backup while changes are pending.
- Saving indicator.
- Saved indicator.
- Failed-save indicator.
- Automatic retry for transient failures.
- Recover unsaved drafts after reopening the editor.
- Warn before leaving with unsaved changes.
- Prevent concurrent editing conflicts.
- Use optimistic locking or equivalent version checking.

Autosaving a published page must not change its public
content until the administrator explicitly updates it.

REVISION HISTORY

- Save previous versions.
- Display revision author.
- Display revision date and time.
- Preview previous versions.
- Compare revisions.
- Restore previous versions into the editor.
- Confirm before restoration.
- Preserve the current version when restoring.
- Implement configurable revision retention.

--------------------------------------------------
PHASE 10 — LIVE PREVIEW
--------------------------------------------------

Implement a functional preview system.

- Preview unsaved pages.
- Preview saved drafts.
- Preview scheduled pages.
- Desktop preview.
- Tablet preview.
- Mobile preview.
- Fullscreen preview.
- Open preview in a new tab.
- Render using the same components as the public website.

Preview requirements:

- Require authorized access.
- Use secure temporary preview sessions or signed URLs.
- Prevent preview indexing.
- Do not add previews to the sitemap.
- Do not increment public view counts.
- Do not trigger production analytics.
- Do not accidentally publish changes.

--------------------------------------------------
PHASE 11 — SEO AND SOCIAL SHARING
--------------------------------------------------

Create a professional SEO panel.

Include:

- SEO title
- Meta description
- Canonical URL
- Focus keyword
- Index / Noindex
- Follow / Nofollow
- Open Graph title
- Open Graph description
- Open Graph image
- Twitter card metadata
- Google search preview
- WhatsApp-style link preview
- Facebook-style link preview
- Character counters
- SEO recommendations
- Transparent SEO checklist score

Ensure metadata is rendered in the initial server HTML.

Support metadata updates during Inertia navigation.

Implement appropriate structured data:

- WebPage
- AboutPage
- ContactPage
- BreadcrumbList
- Organization where verified information is available

Use FAQPage schema only when appropriate and matching
visible FAQ content.

Add automatic sitemap generation or invalidation when:

- A page is published
- A page is updated
- A page is unpublished
- A page is deleted
- A scheduled page becomes public

Exclude drafts, private pages, previews, password-protected
pages, noindex pages and externally canonicalized duplicates.

Preserve existing imported article canonical URLs.
Exclude externally canonicalized articles from the new site's
sitemap.

Fix incorrect route names and missing sitemap dependencies.

Do not promise specific search rankings or social platform
preview layouts.

--------------------------------------------------
PHASE 12 — DYNAMIC PAGE ROUTING
--------------------------------------------------

Support the existing public page URL:

/page/{slug}

Allow existing static URLs such as:

/about-us
/contact-us
/privacy-policy
/terms-and-conditions
/disclaimer
/editorial-policy

to resolve to published CMS content when configured.

Preserve existing public URLs.

Requirements:

- Avoid conflicts with Laravel routes.
- Reserve administrative and application routes.
- Do not create an unrestricted catch-all route.
- Implement permanent redirects for changed slugs.
- Prevent redirect loops.
- Handle unpublished pages correctly.
- Prevent duplicate canonical URLs.
- Return proper 404 responses.

--------------------------------------------------
PHASE 13 — PAGE MANAGEMENT DASHBOARD
--------------------------------------------------

Improve /pages.

Include:

- Total pages
- Published pages
- Draft pages
- Scheduled pages
- Private pages
- Trashed pages

Features:

- Search
- Status filtering
- Template filtering
- Author filtering
- Date filtering
- Sortable columns
- Pagination
- Thumbnail preview
- Quick edit
- Duplicate
- Preview
- Copy URL
- Publish
- Unpublish
- Schedule
- Move to trash
- Restore
- Permanent delete with confirmation
- Bulk actions with permission checks
- Revision history
- Parent and child page hierarchy

--------------------------------------------------
PHASE 14 — REUSABLE COMPONENT ARCHITECTURE
--------------------------------------------------

Avoid creating one enormous React component.

Organize reusable components using a structure similar to:

resources/js/features/pages/
    components/
        PageEditor.tsx
        PageToolbar.tsx
        PageCanvas.tsx
        BlockLibrary.tsx
        BlockSettings.tsx
        PageSettings.tsx
        PagePreview.tsx
        PageSeoPanel.tsx
        RevisionHistory.tsx
        TemplateGallery.tsx
        LayerNavigator.tsx
    blocks/
        HeroBlock.tsx
        HeadingBlock.tsx
        TextBlock.tsx
        ImageBlock.tsx
        ColumnsBlock.tsx
        ButtonBlock.tsx
        GalleryBlock.tsx
        FAQBlock.tsx
        TeamBlock.tsx
        ContactBlock.tsx
    hooks/
        usePageBuilder.ts
        usePageAutosave.ts
        usePageHistory.ts
    utils/
        blockRegistry.ts
        blockDefaults.ts
        slugify.ts
        seoAnalysis.ts
    types/
        page.ts
        block.ts

Backend structure should use appropriate:

- Form Request classes
- Policies
- Services
- Models
- Resources
- Controllers
- Validation rules
- Events and listeners

Create and Edit must reuse the same editor components.

Use a shared block renderer for public pages and previews.
Keep editor-only dependencies out of public bundles.

--------------------------------------------------
PHASE 15 — PERFORMANCE AND SECURITY
--------------------------------------------------

- Lazy-load the visual editor.
- Lazy-load heavy block configuration panels.
- Avoid unnecessary React re-renders.
- Avoid N+1 database queries.
- Cache published content where appropriate.
- Invalidate caches when content changes.
- Never cache private previews as public content.
- Sanitize rich text and custom HTML.
- Validate URLs, embeds and uploaded files.
- Enforce authorization for every write endpoint.
- Protect autosave and preview endpoints.
- Maintain CSRF protection.
- Prevent stored XSS.
- Prevent mass assignment vulnerabilities.
- Ensure accessible keyboard navigation.
- Support reduced-motion preferences.
- Support light mode and dark mode.
- Ensure mobile responsiveness.

--------------------------------------------------
PHASE 16 — TESTING
--------------------------------------------------

Create and run automated tests covering:

- Create page
- Edit page
- Save draft
- Publish page
- Schedule page
- Timezone conversion
- Private pages
- Password-protected pages
- Duplicate page
- Delete and restore page
- Permission enforcement
- Hindi slugs
- Duplicate slug validation
- SEO metadata persistence
- Custom block storage
- Block rendering
- Nested layout validation
- HTML sanitization
- Image uploads
- Preview authorization
- Autosave recovery
- Revision restoration
- Concurrent editing conflicts
- Navigation visibility
- Parent-page cycle prevention
- Sitemap inclusion and exclusion
- Canonical URLs
- Server-rendered social metadata
- Existing rich-text page compatibility

Run browser tests for desktop, tablet and mobile.

Run applicable Laravel tests, TypeScript checks,
frontend lint checks and the production Vite build.

Use isolated test databases and storage.

Do not publish test content to the real website.

--------------------------------------------------
FINAL DELIVERABLES
--------------------------------------------------

Provide:

1. Existing feature audit.
2. Implementation summary.
3. List of created and modified files.
4. Database migration details.
5. New package dependencies and justification.
6. Completed feature checklist.
7. Automated test results.
8. Browser testing results.
9. Production build results.
10. Remaining issues and limitations.
11. Deployment instructions.
12. Rollback instructions.
13. Instructions for creating a custom About Us page.
14. Suggested detailed Git commit message.

Complete the work in manageable phases.

Verify each phase before proceeding.

Do not claim a feature is complete unless it is implemented
and verified. Clearly identify functionality that remains
untested or incomplete.