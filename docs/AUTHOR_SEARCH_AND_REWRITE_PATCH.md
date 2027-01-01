# Author search and rewrite recovery

This change restores clean URL rewriting and adds author-based article discovery without restoring actor/role modules or creating database tables.

## Author search

- Uses the existing `mac_art.art_author` column.
- Clicking an author on an article detail page opens `/author/{encoded-author}.html`.
- The author page lists matching articles and supports pagination.
- Filtering is exact-match on `art_author`; author requests bypass the Meilisearch shortcut so it cannot discard the author constraint.
- No database migration or full application redeployment is required.

## Photo URL rewrite rules

- Public picture URLs use the `photo` prefix: `phototype`, `photoshow`, `photodetail`, `photosearch`, `photoread`, and `photorss`.
- Internal PHP controller names remain `art/*`; this is intentional and avoids renaming application modules or database fields.
- The author landing page remains `/author/{author}-{page}.html`; its controller is still `art/author`.

## Restored URL settings page

- The compact admin menu previously removed the URL settings entry while leaving its view template behind; the corresponding controller action was also missing.
- The URL settings page is restored at System → URL 地址设置. It saves only the supported `path` and `rewrite` keys and merges them into the existing configuration, preserving unrelated settings.
- Internal configuration keys such as `path[art_type]`, `path[art_detail]`, and `rewrite[art_id]` intentionally retain their legacy names. They are consumed by existing CMS URL builders; the public route prefix and preset examples use `photo`.
- The photo presets are `phototypehtml/{id}` and `photohtml/{id}`.

## Rewrite rules

- Apache: copy the repository-root `.htaccess` into the website document root.
- Nginx (宝塔): add the directives from `nginx-rewrite.conf` inside the site's existing `location / { }` block (or include that file from inside the existing block). Do not add a duplicate `location /` block. Preserve the current PHP-FPM and static-file locations, then test and reload Nginx.
- The Nginx file is a location-body snippet, not a complete virtual-host configuration.

After updating the files, clear the ThinkPHP runtime cache and browser cache. Do not reinstall the CMS or import install.sql.
