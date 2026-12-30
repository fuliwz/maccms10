# Phase 2 slim and upgrade audit

Audit date: 2026-12-30
Base branch: master

## Confirmed findings
- `application/admin/controller/Update.php` is absent.
- The update view and original `static_new/js/update.js` pointed at `/admin/update/step1.html`; the slim branch removes that dead online-upgrade action and displays an explicit offline-upgrade warning instead.
- The original update JavaScript contains an invalid loop condition (`i <tr scripts.length`) and can dereference a missing `v` query parameter.
- `application/admin/controller/Index::welcome()` only checks for the database update script; it does not execute an upgrade.
- `application/extra/version.php` previously documented the absent updater controller.
- The database update script contains historical schema migrations and idempotent configuration injection. It must not be trimmed merely because a corresponding module is no longer exposed in the simplified UI.
- Existing PHP CI excluded `thinkphp/`; it also did not syntax-check the update JavaScript or execute the regression fixtures.

## Upgrade invariants
1. Keep `install.php` and all of `application/install/`.
2. Keep `application/data/update/database.php` intact unless every old migration is covered by a tested replacement path.
3. Include `application/extra/version.php` in release update packages so `version.code` and `update_hash` advance.
4. Do not include operator runtime configuration files in generic update ZIPs (except release-managed `version.php`).
5. Inject new runtime defaults only when keys are missing; preserve explicit values such as `'0'`, `''`, and custom strings.
6. Keep installer defaults and update defaults aligned.
7. Keep ThinkPHP bootstrap, drivers, template engines, Composer dependencies, addon loader, and archives required by install/import/backup/collect.
8. Before deleting any model/table support, search PHP, templates, JS, routes, auth menus, addons, and serialized configuration references, then add old-database regression coverage.

## Validation gates
- PHP 8.0 syntax checks over application, addons, extend, tests, and root entry scripts.
- JavaScript syntax checks for maintained scripts.
- Run the regression fixtures that target modules retained in the slim build.
- Verify visible admin routes, controller actions, and template fetch targets.
- Verify installer defaults and update defaults remain aligned.
- Verify update package excludes runtime configs and includes version metadata.
- Do not advertise online update as supported until the updater exists and end-to-end upgrade tests pass.

## Known blockers
- Online update execution is absent from this repository; only an update prompt and database migration script exist.
- No old-installation end-to-end upgrade fixture or update-package manifest/build workflow was identified.
- Three legacy regression fixtures still target removed modules: `admin_cash_user_csrf.php` (Cash), `resource_hub_timming.php` (ResourceHub), and the retired `ResourceCheck` portion of `admin_write_csrf.php`. CI skips the two whole legacy tests and the ResourceCheck assertions were removed; the remaining Collect/Base CSRF check stays active.
- This audit does not invent an updater or run destructive DB migrations.
