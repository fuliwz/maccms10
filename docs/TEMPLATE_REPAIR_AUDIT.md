# Template Repair Audit

Date: 2026-12-30

Base commit: `978b3e2a18b0aed31f8d31d23d23674dbac38ae6`

## Scope

Align the novel reader and article detail templates with the Phase 4 slim-build boundary: public article reading remains available, while removed member/VIP/payment features are not referenced by these two templates.

## Changes

- `template/default/html/art/read.html`
  - Render selected article page content directly.
  - Remove the VIP/popedom upgrade gate and recharge modal include.
  - Remove member-only favorite controls and the member reading-history tracker.
  - Remove leftover member state and authentication branching, and calls to the removed `api.php/user/get_read_chapters` endpoint.
  - Keep chapter navigation, font-size preference, and guest reading progress in browser local storage.
  - Article-level password protection remains enforced by `application/index/controller/Art::read()` before this template is rendered.
- `template/default/html/art/detail.html`
  - Remove the member favorite control and its `user/ajax_ulog` / `user/ulog_del` requests.
  - Keep reading, article metadata, rating, comments, sharing, and related-article UI.
- `tests/regression/novel_reader_guest_access.php`
  - Assert public chapter content and local progress remain available.
  - Assert removed member/VIP/payment endpoints and controls do not return.
- `.github/workflows/php-lint.yml`
  - Add the regression test to the PHP 8.0 CI list.

## Validation boundary

The source-level regression is included in CI. No browser-rendering or production database test is claimed. Before production deployment, verify an unlocked article, a password-protected article, chapter navigation, local progress, images in chapter content, and the article detail page on a PHP 8.0 deployment clone.
