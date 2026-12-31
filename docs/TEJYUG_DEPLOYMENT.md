# Tejyug News deployment and rollback

This is a release checklist. No production actions were taken.

## Before switching traffic

1. Snapshot the database, public uploads, environment settings and current release. Keep the old build and editor assets available. Confirm the tested PHP version (8.4), XMLWriter, GD with WebP, optional AVIF, Node, npm, Composer, PHP-FPM, a shared cache store and the storage symlink. Confirm CLI and FPM read the same environment. Review pending migrations. The new migration adds nullable language and image_alt fields and a noindex flag on article_meta. Apply it before loading the new editor.
2. Set APP_ENV=production, APP_DEBUG=false, APP_URL=https://tejyugnews.com and INERTIA_SSR_ENABLED=true. Set the correct VITE_APP_NAME before building. Use PUBLICATION_EMAIL for a verified public contact, replacing the old newsportal.com defaults, and PUBLICATION_PROFILES for verified HTTPS profile URLs separated by commas. Omit profiles that have not been verified. The new config does not establish ownership.
3. Confirm HTTPS, the primary host and trusted proxy settings. Do not accept arbitrary forwarded host headers. Keep the renderer private on port 13714. Verify the build host and renderer have compatible Node versions and production JS dependencies. Build in a new release directory with shared uploads. Ensure Vite's development hot file is absent there.
4. Inspect the supplied Nginx and systemd examples. Substitute real paths, service accounts, PHP socket, certificates and domain configuration. Retain existing upload limits, access restrictions, security headers and proxy rules. Test both configurations before enabling them. If a physical sitemap file exists, keep a backup and ensure Nginx sends XML requests to Laravel.

## Release commands

Run in the prepared release directory after reviewing the target environment. The migration command runs **all** pending migrations.

```sh
composer install --no-dev --prefer-dist --optimize-autoloader
npm ci
npm run build:ssr
php artisan migrate:status
php artisan migrate --pretend
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan sitemap:generate
```

Check the route cache command on staging first. Preserve the app's existing queue and scheduler configuration. If the public storage link does not exist, verify the configured disk and use php artisan storage:link. Do not replace a working shared storage path.

Switch the release symlink atomically. Install the reviewed service file under /etc/systemd/system/tejyug-ssr.service. Verify the service host supports systemd IP filtering or enforce loopback access in the firewall. Do not expose the SSR HTTP service or its shutdown endpoint publicly.

```sh
sudo systemctl daemon-reload
sudo systemctl enable tejyug-ssr
sudo systemctl restart tejyug-ssr
php artisan inertia:check-ssr
sudo nginx -t
sudo systemctl reload nginx
sudo systemctl reload php8.4-fpm
php artisan queue:restart
```

Set OPcache on in FPM. Size the file table above the actual PHP file count and monitor free memory and restarts. Reload FPM on deploy if timestamp validation is disabled. Set pm.max_children from available FPM memory divided by measured high-percentile worker RSS, leaving room for the OS, MySQL, Redis and the renderer. Monitor queue depth and slow requests. Cache only public fragments. Use CACHE_STORE=redis only with a configured and monitored Redis connection. The database cache also works.

## Images

Run a small batch first. Ensure sufficient storage, memory, permission to write storage/app/public/news-images, and adequate free CPU. Generated derivatives are public. Only use this command on images licensed for publication. The command does not download remote files.

```sh
php artisan news:images --after=0 --limit=100
```

Resume using the last printed article ID. Schedule controlled batches after publication if desired. Start at zero periodically to revisit edits or newly published older IDs. Successful manifests are skipped. Errors identify the article to investigate and retry. Original uploads are retained. Unsupported or oversized inputs and remote paths use existing URLs. Use an editor-supplied high-quality social image where possible. No automatic cropping of headlines or news artwork is performed.

## Smoke tests and Search Console

- Inspect a published story with curl and a JS browser. Check one title, description, canonical, H1, article body and main image. Compare HTML with JS disabled and with SSR stopped on staging. Verify that signed-in content, drafts, unpublished URLs and admin pages are never publicly cached. Check comments, bookmarks, share buttons, admin saves and article language/visibility changes.
- Confirm sitemap.xml and news-sitemap.xml are XML with HTTP 200, not static files or login redirects. Check robots.txt, a genuine 404, an old imported URL, pagination and a WhatsApp preview parameter. Check that GTM-PGRFNW7T appears once in the document. In Tag Assistant verify the first load and one client-side navigation each generate one page view when consent permits. Use either enhanced history tracking or one GTM History Change trigger. Do not add both. Exclude private paths, sensitive query strings and user identifiers in the container.
- In [Search Console](https://search.google.com/search-console) verify the domain with the actual DNS token for your account. Submit https://tejyugnews.com/sitemap.xml and https://tejyugnews.com/news-sitemap.xml when the latter contains eligible stories. Use URL Inspection on Hindi and English articles and check declared and selected canonicals. Monitor Page Indexing, Sitemaps, Core Web Vitals, Discover and News reports if available.
- Validate a public article URL in [Rich Results Test](https://search.google.com/test/rich-results) and [Schema.org Validator](https://validator.schema.org/). Verify logo, images, bylines, visible dates, original publisher, language and author links. Use [Google article guidance](https://developers.google.com/search/docs/appearance/structured-data/article) and [news sitemap requirements](https://developers.google.com/search/docs/crawling-indexing/sitemaps/news-sitemap). News feeds cover the preceding 48 hours, with at most 1,000 stories per file. Inclusion is not guaranteed.
- Publish approved editorial and corrections policies as CMS pages with slugs editorial-policy and corrections-policy. Footer links appear when those pages are published. Review About, Contact, ownership, funding, corrections process, author biographies and attribution. Do not substitute invented policy or staff details. Verify any external distribution rights before changing imported canonicals.
- Recheck [PageSpeed Insights](https://pagespeed.web.dev/) after deployment. Record at least three comparable mobile and desktop runs for the homepage and articles, and track field data separately. Investigate weak results using actual server timings, cache hit rates, media sizes, external resources and JavaScript execution.

## Rollback

If rendering fails, set INERTIA_SSR_ENABLED=false and rebuild the configuration cache. The Blade metadata and client fallback continue to work. For a full rollback restore the previous release, compiled assets, service and Nginx configuration. Restart the appropriate renderer and PHP workers, reload validated Nginx settings, and refresh the application caches for the restored release. Keep the additive columns and generated media until rollback is verified. Dropping the new fields would discard editorial changes. Check login, publishing, canonical links, images and responses again before closing the release.
