# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

Leafmark is a multi-user book tracking app: book collections with reading status/progress, tags, series, covers, yearly reading challenges, statistics, book clubs (`family` in code, routes and database), and imports from external book APIs, Amazon, Goodreads CSV and ZIP backups.

**Stack:** PHP 8.5 · Laravel 13 · Postgres 16 (production and tests) · Blade + Alpine.js + Tailwind 3, built with Vite · serversideup/php (FPM + Nginx) image · GitHub Actions → GHCR → Coolify.

Version: `app.version` in `config/app.php`, shown in the footer with the commit hash (from `VERSION_HASH`, written at image build).

## ⚠️ Things that bite

- **Book route keys are `<timestamp of added_at>-<id>`.** The timestamp alone is not unique (Goodreads only exports the day). Older links with only the timestamp or ID still resolve. `Book::resolveRouteBinding()` always scopes to `auth()->id()`. Routes use `where('book', Book::ROUTE_PATTERN)`.
- **Route order in `routes/web.php` matters:** cover routes before `DELETE /books/{book}`; specific `/books/...` routes before `Route::resource('books')`.
- **Postgres only** (production, CI and tests). Postgres `LIKE` is case-sensitive: use `whereLike()` for user-facing search. Tests need the Postgres container running (`docker compose up -d db`).
- **`APP_KEY` must never change in production**: 2FA secrets and recovery codes are stored with the `encrypted` cast.
- **`env()` only inside `config/`.** The container runs `config:cache` on start, so `env()` elsewhere returns null (e.g. `ADMIN_EMAIL` is read via `config('app.admin_email')`).
- **`SystemSetting` reads the DB directly (no cache)**; SMTP is configured at runtime from `system_settings` by `DynamicMailConfigServiceProvider`. Admin → System Settings edits registration, SMTP and API keys; secrets (`smtp_password`, `google_books_api_key`, `bigbook_api_key`) go through `SystemSetting::setSecret()` / `getSecret()` (encrypted with `APP_KEY`, legacy plaintext still readable).
- **Merging to `main` deploys to production.** The workflow pushes `ghcr.io/<owner>/leafmark:latest` and, because the repo variable `AUTO_DEPLOY=true` is set, triggers the Coolify webhook. Work on branches.
- **No personal data of the maintainer** in code, docs, commits or issues: no names, email addresses, private domains, locations or account-specific tokens. Use placeholders (`<owner>`, `example.com`) and environment variables (e.g. `APP_IMAGE`, `GOOGLE_SITE_VERIFICATION`). Only exception: the public self-hosting guide (`app.server_guide_url` and its link in the handbook).
- **One container only.** Nothing is queued (`QUEUE_CONNECTION=sync`) and nothing is scheduled (`routes/console.php` is empty), so there is no worker or scheduler. Adding queued jobs or scheduled tasks requires adding those containers to `deploy/docker-compose.coolify.yml`.

## Commands

```bash
php artisan test                         # full suite against Postgres database leafmark_test (see phpunit.xml)
php artisan test --filter=MagicLinkTest  # single class or method
php artisan test tests/Feature/StatsTest.php

php artisan serve & npm run dev          # local dev (Postgres from docker-compose.yml)
npm run build                            # production assets → public/build
docker compose up -d --build             # run the production image locally on :8080
```

There is no linter or formatter configured. Tests call `withoutVite()` (in `tests/TestCase.php`), so no asset build is needed to run them.

## Documentation

Update whatever a change affects, in the same commit:

- `handbuch/<Seite>.md` (German): all details for operators and users. It is the **source of the GitHub wiki**.
- `README.md`: only for a new module or a changed quick start; keep it short.
- `CLAUDE.md`: changes to architecture, rules or workflows.
- `resources/views/landing.blade.php`: public project landing page; update its texts (`landing` in `lang/*/app.php`, all six languages) when a feature they describe changes.
- Wiki: `.github/workflows/wiki.yml` regenerates it on every push to `main` that changes `handbuch/` (it runs `scripts/build-wiki.py --push`), so no manual step is needed. Preview with `python3 scripts/build-wiki.py --out /tmp/wiki`. Never edit the wiki by hand; pages missing from `handbuch/` are removed.

Finish changes by committing and pushing to `main`.

## Deployment

Follows the owner's deployment standard: **Coolify never builds.**

1. `.github/workflows/build.yml`: tests (Postgres service) → Docker build (`pull: true`, weekly rebuild for PHP patches) → push to GHCR → print `php -v` → fail if the frontend bundle contains anything that looks like a key.
2. Coolify runs `deploy/docker-compose.coolify.yml` (app only) as a "Docker Compose Empty" resource and only pulls images. Postgres is a **separate Coolify resource**; the app reaches it via the external `coolify` network and `DB_HOST`. Do not add a `db` service to that compose file. Edits to that file must be pasted into Coolify by hand.
3. On container start, serversideup AUTORUN runs `migrate --force`, `storage:link` and the config/route/view caches. There is no entrypoint script.
4. Rollback: set `APP_TAG` in Coolify to a `sha-…` or semver tag and redeploy. Don't roll back to images built with an unpatched PHP.

**PHP version lives in three places, changed together:** `Dockerfile` (`ARG PHP_VERSION`), `composer.json` (`"php"`), `.devcontainer/devcontainer.json` (image tag).


## Architecture

### Legal notice, privacy policy and terms of use

`/impressum`, `/datenschutz` and `/nutzungsbedingungen` (`LegalController`, views in `resources/views/legal/{de,en}/`). Operator details come only from Admin → System Settings (`SystemSetting::LEGAL_KEYS`), never from the repository. Until `legal_published` is set, only admins see the pages (preview) and no links appear. The long texts exist in German (authoritative) and English only (exception to the i18n rule); other languages get English.

**The privacy policy describes what the code does.** Any change to stored personal data, cookies, logs, external services or what other users can see must update both language versions in the same commit. Cloudflare Web Analytics is injected outside the app, so its section depends on the operator's checkbox (`legal_cloudflare_analytics`, default off). Requests to external services never contain user data (no name, email or IP).

The terms state a minimum age of 13 (also shown at registration, no age is asked or stored) and that users can delete their account themselves (`UserSettingsController::destroy()`, password required). All account deletions go through `AccountDeletionService`, which also removes the cover files; the last admin cannot delete their own account.

### Authentication (order of preference)

1. **Passkeys:** `laravel/passkeys` (package routes under `/passkeys/*` and `/user/passkeys*`) plus the `@laravel/passkeys` JS client. The Alpine components `passkeyLogin` and `passkeyRegister` live in `resources/js/app.js`. Managing passkeys requires the `password.confirm` middleware (`ConfirmPasswordController`).
2. **Magic link:** `MagicLinkController` + `LoginToken` (SHA-256 hashed, 15 min, single use, uniform response). Only available when SMTP is enabled. The GET from the email shows a confirm page and the POST consumes the token, so mail scanners can't burn it. The first magic-link login offers passkey setup once (`users.passkey_prompted_at`).
3. **Password + mandatory TOTP 2FA:** `LoginController` only validates the password and stores `login.id` in the session. `TwoFactorLoginController` then shows the challenge, or forces 2FA setup when none is configured. `TwoFactorService` wraps google2fa (replay-protected via cache) and the recovery codes. Admins can reset 2FA.

**Email confirmation** (`EmailVerificationService`, `EmailVerificationController`): only active when SMTP is enabled; without SMTP new accounts count as verified. The link carries an encrypted token (purpose, user, old and new address, 60 min) instead of a table row, and ends on a confirm page like the magic link. The app's own `verified` middleware (`EnsureEmailIsVerified`) guards all signed-in routes; put new ones into that group. Changing the address in the settings only takes effect after confirmation. Unverified accounts get the confirmation mail instead of a magic link, so nobody can prepare an account for someone else's address. `User` deliberately does not implement `MustVerifyEmail`, which would send Laravel's own mail as well.

All logins set `last_login_at` through a `Login` event listener in `AppServiceProvider`. Settings → "Sign-in & security" (`SecuritySettingsController`, `/settings/security`) manages passkeys and 2FA.

First registered user, or the user whose email matches `ADMIN_EMAIL`, becomes admin (`RegisterController`; with SMTP, `ADMIN_EMAIL` applies once the address is confirmed). Registration modes (open / invitation / domain / code) come from `SystemSetting`.

**Invitations** (`InvitationService`, `Invitation`, mode `invitation`, `SystemSetting::isInvitationOnly()`): visitors send a request at `/invitation` and confirm their address by email (status `unconfirmed`, invisible to admins); then admins are notified, the visitor gets a receipt, and admins decide under Admin → Invitation requests, the link (SHA-256 hash stored, 7 days, single use) goes to the requested address. `RegisterController::registerInvited()` uses it up and takes the address from the invitation, never from the form. Book club owners (`family_id` set) invite people by email the same way; those rows never appear in the admin list. Needs SMTP. The name in "How do you know …?" is a system setting, never in the repository. Because there is no scheduler, the `DeleteOldInvitations` middleware deletes old rows once a day after a page view; the periods are promised in the privacy policy.

### Rate limiting

Named limiters live in `AppServiceProvider::configureRateLimiting()`: `login` (password, magic link, 2FA, confirm), `register`, `verify-email` (email confirmation; mails per account are limited in `EmailVerificationService`), `external-api` (30/min and 500/day per user, applied in `BookController::middleware()` to every action that calls external book APIs or Amazon), `invitation-request` (public request form), and `expensive` (imports and exports). New endpoints that are costly or call external services need one of these.

Daily limits that span several routes live in `DailyLimitService`: mails to users (per recipient and for the whole instance; call `allowMail()` before every new kind of mail, or `allowNotification()` / `allowConfirmation()` when strangers can trigger it) and cover uploads (volume per user). They must never block passkey or password sign-in.

### Data model

User → Books, Tags, ReadingChallenges, ImportHistory, BookViewPreferences, Passkeys, LoginTokens; User ↔ Family (`family_id`, family `owner_id`, so the relationship is circular). Book → BookCovers, ReadingProgressHistory; Book ↔ Tag via `book_tag`. Books have status `want_to_read` / `currently_reading` / `read` with `added_at` / `started_at` / `finished_at`. Everything is user-scoped. Family membership (shown as "book club" / "Buchclub" in the UI) does **not** share the library; members only see each other's name, email, book count and the book currently being read (`books/partials/family-reading-widget`). Admins cannot see other users' books. Deleting books or users cascades in the database only, so cover files are removed explicitly (for accounts by `AccountDeletionService`; `CoverImageService::pathsForBooks()` before, `deleteUnused()` after).

### External book data

Services in `app/Services/`: Google Books, Open Library, BookBrainz, Big Book API, Deutsche Nationalbibliothek (`DnbService`, SRU + MARC21-xml, results cached 24 h, text normalized to Unicode NFC because the DNB delivers decomposed umlauts), Amazon scraper. `GoogleBooksService` searches ISBNs as `isbn:` and passes everything else unchanged to Google (no title/author guessing), uses a 10 s timeout, retries without key when Google rejects it, and exposes `lastError` (`quota`, `key_rejected`, `unavailable`), which the search page shows as a notice. Google Books and Big Book only appear as sources when a key is set. `BookController::mergeSearchResults()` takes results in source order and dedupes by ISBN-13 and ISBN-10; DNB results go first for German ISBNs (978-3…) or a German UI. API keys are system settings (Admin → System Settings), with a `GOOGLE_BOOKS_API_KEY` env fallback. `BookController::create()` merges multi-source search results. Covers are stored on the `public` disk under `covers/`, always through `CoverImageService`: the file extension comes from the image content, never from the client's file name, and downloads only go to public addresses (checked again for every redirect). `docker/nginx/storage.conf` serves everything under `/storage/` as an image or a plain download, never as a page. "Refresh from API" only accepts the cover URL that `fetchApiData()` offered (kept in the session). **Missing covers** (`MissingCoverController`, `CoverSearchService`, `/covers/missing`): goes through books without a cover one by one, the user picks a suggestion or skips (`books.cover_skipped_at`, skipped books come last). `store()` only downloads URLs that `next()` offered (kept in the cache, because the page loads one book ahead). Open Library covers are loaded by the browser (`fetchCoverFile()` in `app.js`, the Internet Archive allows CORS) and sent along as a file, because some servers cannot reach the Internet Archive; the server download is the fallback. Report failed downloads as 422 with `error`, not 5xx: Cloudflare replaces 5xx bodies. Cover fallback order is primary cover → first cover → `local_cover_path` → external URL.

### Imports and exports

- Goodreads CSV: `ImportController` + `GoodreadsImportService`, session-based upload → preview → execute. Exclusive shelf → status, other shelves → tags, "(Series, #n)" split from the title, main author only, binding → format, one savepoint per row (a failing row must not abort the Postgres transaction). The import tag is optional.
- ZIP library backup: `LibraryTransferController` + `LibraryExportService` / `LibraryImportService`. Schema version 1, path-traversal checks, duplicate strategies `skip` / `overwrite` / `keep_both`.

Both record runs in `ImportHistory`.

### Frontend

Blade views per feature in `resources/views/`; layout `layouts/app.blade.php`. The main navigation is one `$navItems` array rendered as a top bar on desktop and a bottom tab bar on mobile. Alpine and the passkey client are bundled in `resources/js/app.js`; Chart.js only loads on the stats page (`resources/js/charts.js`). Errors appear on the page next to their trigger, never via `alert()`: use Alpine state, or `partials/inline-error` with `showInlineError(id, message)` in plain scripts. Server-side errors: `partials/field-error` below the field, or `partials/form-errors` for pages without field errors. `success`, `error` and `info` flash messages appear only in the layout, never again in a page. Labels stay visible above the field (a placeholder is only an example). Slow forms get `data-busy="<text>"` (locks the buttons; `data-busy-scope` on a wrapper also locks neighbouring ones; use it for everything that sends mail, calls external services or uploads), long forms `data-warn-unsaved`. Cover images get `bg-gray-200` as placeholder and `loading="lazy"` in lists. Skeletons only where the browser waits for external sources (`covers/missing`); no full-page loaders. Tailwind scans `resources/views`, `resources/js`, `app` and `lang`, so dynamic class names must appear literally somewhere.

### Landing page

`/` shows `landing.blade.php` when `PROJECT_REPOSITORY` (`<owner>/<repo>`) is set, otherwise the translated `welcome.blade.php`; signed-in users go to their books. The landing page is self-contained (own stylesheet and images in `public/landing/`, no Vite or JavaScript) and translated; the language menu links to `/?lang=xx`, which also serve as `hreflang` addresses. `/sitemap.xml`, `/robots.txt` and `/llms.txt` exist only in that mode (Cloudflare may prepend its own comments to `robots.txt`). `llms.blade.php` reuses the English `landing` texts. The texts must stay true for visitors who use this instance as well as for self-hosters; the FAQ entry about needing a server only appears while registration is open to everyone; in invitation mode its own entry and the section with the two ways (self-host or request an invitation) replace it.

### Internationalization

English is the development language. **Every UI string goes into `lang/en/app.php` and the same keys into `de`, `fr`, `it`, `pl`, `es`.** Messages in controllers use `__()` too. Inside JavaScript always write `@js(__('…'))`, never `'{{ __('…') }}'`: an apostrophe in a translation would break the script and skip the confirmation. Show dates with `->isoFormat('ll')`, not `->format('M d, Y')`. `lang/<locale>/validation.php` translates Laravel's own messages and the field names (English comes from the framework); add new form fields under `attributes`. The locale is per user (`users.preferred_language`, taken from the browser at registration, applied by `SetUserLocale` middleware). Visitors get the language chosen on the start page (`/?lang=xx`, kept in the session), then the browser language, then `APP_LOCALE`. Mails to users need `->locale($user->preferred_language)`, because guest requests run in the visitor's language. URLs carry no locale prefix, and old `/de/...` URLs 301-redirect.
