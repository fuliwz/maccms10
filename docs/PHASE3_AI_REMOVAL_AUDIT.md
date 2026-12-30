# Phase 3 AI removal audit

Audit date: 2026-12-30
Base: `phase2/slim-audit-fixes`
Branch: `phase3/remove-ai`

## Removed runtime features

- AI content addon `addons/aicontent` and deployed static assets.
- AI SEO generation commands, controller actions, status fields, batch UI and JavaScript.
- AI cover generation/revert controller actions and editor UI.
- AI search, chat, embedding, provider, external catalog enrichment and rate-limit services.
- Frontend AI chat page and endpoint; AI captcha verification mode.
- System configuration pages/actions for AI SEO, AI cover, AI search, assistant, theme AI and AI content.
- UEditor AI toolbar entry, driver configuration, prompt actions and dialog assets.
- AI-only images, chat CSS/JS, and the search header AI badge.

## Preserved functionality

- Ordinary keyword search and non-AI search APIs.
- Manual SEO configuration and normal SEO metadata output.
- Manual content editing, standard image upload, and existing video/article data.
- Non-AI editor features and standard UEditor toolbar actions.
- Ordinary content quality, analytics, task scheduling and trusted proxy configuration.
- Installer, ThinkPHP runtime, Composer dependencies and database upgrade framework.

## Installer and upgrade behavior

- New installation no longer creates `ai_search` or `ai_content` defaults.
- Upgrade migration no longer injects AI configuration defaults.
- New installation and upgrade no longer register `content_ai_annotate` scheduled task.
- Historical schema creation for `seo_ai_result` and `content_ai_annotation` remains in the ordered database migration script for compatibility with existing upgrade histories. No current controller/model/service uses these tables.
- Existing installations may still have old AI keys in `application/extra/maccms.php`; this branch does not silently delete user-held API keys. They are no longer read by the application. Clean them manually only after backing up the configuration.

## Validation

- PHP 8.0 lint across application, addons, extend, tests and root entry scripts.
- JavaScript syntax validation for the modified UEditor configuration and update notice script.
- Regression `tests/regression/no_ai_modules.php` checks removed files, endpoints, settings and scheduled task references.
- Existing regression tests for CSRF, API limits, collection SSRF/source policy, templates, DDL and task configuration remain enabled.

## Remaining audit cautions

- A full database-backed installer and old-site upgrade rehearsal is still required before release.
- Third-party addons may independently contain AI functionality; this pass removes the first-party AI modules found in this repository, not arbitrary external addon code.
- The old AI database tables are retained as migration history; removing those tables from live installations would require a separate, explicit destructive data migration.
