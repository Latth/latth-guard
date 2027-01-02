# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

LatthGuard is a Laravel 12 application that gives the login codes of shared game accounts to customers of game resellers: codes that Steam, Rockstar, EA, Ubisoft and Epic Games send by email, and 2FA (TOTP) codes. Stores (resellers) register accounts and generate license keys; customers use a key to see an account and get its codes.

## Commands

- **Dev server:** `composer dev` — runs PHP server, queue listener, and Vite concurrently
- **Setup:** `composer setup` — install deps, generate key, migrate, build assets
- **Install:** `php artisan guard:install` — asks for the settings, writes `.env`, migrates and creates the first store; `--demo` adds sample data, `--no-interaction` uses the options and defaults
- **Log in without mail:** `php artisan guard:login-link {email}` — prints a link that works once, for 10 minutes; opening it only shows a button, the button logs in
- **Demo data:** `php artisan db:seed --class=DemoSeeder` — store `nova@example.com`, customer `demo` / `demo-password`, key `NOVA-DEMO` (GTA V with a second login, and a free slot)
- **Assets:** `npm run dev` / `npm run build` — pages need the build, tests do not
- **Tests:** `composer test` or `php artisan test` — runs Pest test suite
- **Single test:** `php artisan test --filter=TestName`
- **Lint/format:** `./vendor/bin/pint` (Laravel Pint, PSR-12 style)
- **Migrations:** `php artisan migrate`

## Architecture

### Configuration

Everything an owner may change is in `config/guard.php` and read from `.env`; `docs/configuration.md` lists it. Never call `env()` outside `config/`.

### Authentication Model

The app does NOT use the default `User` model for auth. The auth provider is `Store` (configured in `config/auth.php`). Store owners authenticate via email OTP (no passwords) — a 6-digit code is sent to their `admin_email`, verified, then `Auth::login($store)` is called. Pending codes live in the cache, hashed and tied to the session (`app/Utils/StoreLoginCode.php`).

### Key Domain Models (all in `app/Models/`)

- **Store** — The authenticated user entity: a reseller store. Owns accounts, mailboxes, license keys, API keys, reports, events and reviews. `parent_store_id` set = dealer of that store (`isDealer()`, `parentStore`, `dealers`, `accountAccess`). `sellableAccounts()` = accounts it may give to customers (own, or for a dealer the parent's enabled ones below their limit); `max_generate` (null = unlimited) is checked against `generated_count`; `canUsePanel()` is false when `global_access` is off. `activePredefinedEvents()` = campaigns it has switched on. `logo` is a path on the `local` disk, shown with `logoUrl()`; `contactLinks()` = contact details for customers, never `admin_email`.
- **Account** — A game and its main login: `platform_name`, `username`, `steam_password` (the password of whichever platform it is; `$account->password` reads the same), `email_code` + `mailbox`, `totp_code` + `totp_secret`, and `show_for_all` (whether it appears in the public catalog). `logins()` returns `main` and, if the game wants a second account, `linked`. `onlyGameDetails()` strips all credentials for public views; `toApiResponse()` for API output; `codeSummary()` keeps the old API fields `otp_type` and `has_rockstar`.
- **LinkedLogin** — The second login of a game, at most one per account (Rockstar for GTA V on Steam, EA for FC 25). Same fields with `password`. Account and LinkedLogin share the trait `SignsIn`: `service()` (a `LoginService`, null when the platform sends no readable mail), `serviceName()`, `codeTypes()`. Passwords and 2FA secrets use the `encrypted` cast, are hidden from serialization, and are listed in `ReencryptAccounts::TABLES`. `showcase()` gives the covers on the key and login pages: the newest public games that have one.
- **Mailbox** — A saved mailbox of a store: `email` (lower case, unique per store), encrypted `password`, or `token` for Microsoft. Many accounts can share one, so `LoginMailService` matches the username (Steam) or the recipient (others). The account form picks one (`mailbox_id`) or saves a new one (`mailbox_id=new`, see `AccountRequest::accountData()` and `linkedData()`; fields of the second login start with `linked_`). Deleting it clears `mailbox_id` on accounts. `App\Rules\ReadableMailbox` refuses addresses that cannot be read.
- **LicenseKey** — Keys given to customers (`use_key`). Games are always in `slots`; a free slot (`freeSlots()`) means the customer picks a game. `end_date` is a number of days counted from `first_use`; `refresh_get_time` is hours between codes; `max_codes` (null = unlimited) is the most codes per slot and login. `isUsable()` = not disabled and not expired.
- **KeySlot** — A game bound to a key (up to `max_accounts` per key), with its own timers: `secondsUntilCode($login, $type)` (0 = allowed), `codesLeft($login)` (null = unlimited). Its `account_id` becomes null if the account is deleted; `used_game` is kept for sales history.
- **LoginCode** — One row per slot, login (`main`/`linked`) and type (`email`/`totp`): the last code (never stored for 2FA), when it was taken and the `total`. Resetting a key deletes the rows.
- **Customer** — Optional customer login (`customer` guard, username + password). **CustomerReward** records claimed reward keys.
- **ApiKey** — API keys for external access, created with `ApiKey::issue()`. Only `key_hash` and `last_four` are stored; the key itself is shown once. `allowed_domain` empty = anywhere.
- **Platform** — Platforms a store can add accounts for (Steam, etc.), with an `active` flag.
- **DealerApplication**, **StoreAccountAccess** — Dealer sign-up requests, and which parent-store accounts a dealer may sell (`enabled`, `max_keys`).
- **Notification** — System-wide notices (soft deleted). `public` controls customer visibility, `status` gates display.
- **Language** — A language changed or added in the panel. `texts` holds only the changed texts; a shipped language has no record until something is changed. Use `LanguageService`, never this model directly.
- **Setting** — A choice of the owner made in the panel (`name`, `value`). Use `ThemeService`, never this model directly.
- **StoreEvent**, **PredefinedEvent**, **StorePredefinedEvent**, **StoreReview** — Store landing and customer page content.
- **AccountReport** — Customer-submitted problem reports. Has `problem` (see `PROBLEMS`), `urgency` (1 low, 2 normal, 3 high), `description`, `contact`, `purchase_source`, `status` (1 new, 2 in progress, 3 resolved).

### Database

Every table belongs to a store through a `store_id` foreign key and has standard timestamps. Deleting a store deletes its records; deleting an account only clears `account_id` on keys, slots and reports. SQLite and MySQL/MariaDB are both supported, so avoid engine-specific SQL. `php artisan db:seed` adds the platforms and predefined events and can be run repeatedly.

### Services (`app/Services/`)

Business rules live here; the panel, the customer pages and the API all call the same methods.

- **KeyService** — Generates keys (limits, prefix), binds and replaces games, reward keys, starts the key lifetime
- **CodeService** — `code($slot, $login, $type)`: checks the key, the code limit, the wait time and a per-slot lock
- **LoginMailService** — Reads the login code from the mailbox of a login over IMAP, or through MicrosoftMailService. What differs per service (sender, validity, marker) is in `app/Enums/LoginService.php`; a new service is added there
- **MicrosoftMailService** — Outlook/Hotmail: device code sign-in (`MicrosoftMailboxController`), token refresh, reading mails with Microsoft Graph. Needs `GUARD_MICROSOFT_CLIENT_ID`. A Steam mail without headers is skipped, because the header tells recovery mails apart. It works on a `Mailbox`: `token` empty but `address` set = connection lost
- **RewardService** — "Buy X, get 1 free" campaign progress and claims
- **ThemeService** — The theme of the customer pages: `site()`, `options($theme)` (accent, motion), `storesChoose()`, the preview of a logged-in store (session), and `look($store)`, the `App\Utils\Look` that the layouts use
- **LanguageService** — The languages (`all()`, `active()`), the default, and the texts: `source()` is every text with its English, `shipped()` comes from `lang/`, `changes()` from the panel, `translations()` is both together

A broken rule throws `App\Exceptions\KeyException`. `bootstrap/app.php` turns it into JSON for the API or `back()->with('error')` for web pages, so controllers do not catch it. Show messages with `@include('includes.flash')`.

### Authorization

Ownership is checked on the route, not in the controller: `->can('manage', 'account')` uses `StoreRecordPolicy` (another store's record returns 404), `can:manageDealer,dealer` and `can:review,application` guard the dealer pages. A new `/store` route that receives a record must have it; a test enforces this, and `RouteAccessTest` opens every route as a visitor, customer, store and dealer.

### Controller Responsibilities

- **CustomerController** — Public-facing: code validation, game selection, account details view, reporting. **CustomerAuthController** — optional customer accounts and rewards
- **StoreLoginController** — OTP login flow. **DashboardController** — panel home and sales insights
- **StoreSettingsController** — A store's own name, logo, page address (`slug`) and contact details; `store.logo` serves the picture without a session. `StoreSettingsRequest` refuses addresses used by routes, so a new top-level route needs no extra list
- **AccountController**, **MailboxController**, **LicenseKeyController**, **AccountReportController**, **StoreEventController**, **StoreReviewController**, **ApiKeyController** — one panel section each
- **GuardController** — Customer code requests, Steam store search proxy, and which second login Steam names for a game
- **APIController** — External API. `AuthenticateApiKey` checks `Authorization: Bearer`, the key status and `allowed_domain`, then stores the key in `$request->attributes->get('apiKey')`. See `docs/api.md`
- **LanguageController** — Languages and their texts: editing, adding, the default, language file download and upload
- **ThemeController** — Themes page of the super admin (theme, options, whether stores choose) and the preview a store sees
- **SuperAdminController** — Global store management (toggle `global_access`, delete), notifications, platforms. **SuperAdminDealerController** — dealers, their limits and account access

### Login Code Flow

1. Customer enters license key → validated via `LicenseKey`
2. If the key has free slots: customer is redirected to game catalog (`/game-select`) to bind an account. The catalog shows every account from `sellableAccounts()` (`show_for_all = 0` accounts appear with an "Exclusive" badge).
3. The account page shows one login, or two numbered steps when there is a `linkedLogin`.
4. Email code: `LoginMailService` connects to the mailbox via IMAP (`webklex/php-imap`) and reads the mails of the last 15 minutes newest-first. The sender must match exactly.
   - Steam: skips mails that could hand over the account (`AccountRecovery` header, bodies containing `changepassword/verifyemail/RemovePhone/familyview`), confirms the username appears in the body and extracts the 5-char code.
   - Rockstar, EA, Ubisoft, Epic: the recipient must be the email address of the login, and the code is a 6-digit number alone on its line. Subjects and texts follow the language of the account, so never match on them. Epic mails need a two-factor marker. The other three send the same mail for password or email changes (`isAmbiguous()`), hence the warning in the form and `max_codes`.
5. 2FA code: `TotpService` (wraps `pragmarx/google2fa`) generates it from the stored secret.
6. Timers and limits belong to the slot, login and type, and are shared by the site and the API.

### Middleware

- `admin.auth` → `Authenticate` — requires a logged-in store whose `global_access` is on, else logs out and redirects to store login. Its license keys keep working.
- `guest.auth` → `RedirectIfAuth` — redirects authenticated users to dashboard
- `superadmin.auth` → `SuperAdminAuthenticate` — stacked on top of `admin.auth` for super admin routes under `/superadmin` prefix
- `SecurityHeaders` — global: content security policy (own scripts only, no inline script), no framing, and `no-store` on pages that can show an account. A new external script or font needs a change there.
- `RejectArrayInput` — web routes answer 400 when a field is a list. A form that really sends a list must be exempted.
- `SetLocale` — the visitor's language: the one in the session if it is still on, then the default chosen in the panel, then `APP_LOCALE`
- `DetectStoreDomain` — global, runs before routing: a store's own domain or subdomain opens that store's pages

### Utils

- **TotpService** (`app/Utils/TotpService.php`) — Generates TOTP codes, handles `otpauth://` URL parsing
- **SqliteConnection** (`app/Utils/SqliteConnection.php`) — Makes concurrent SQLite transactions wait for each other instead of failing
- **MailServer** (`app/Utils/MailServer.php`) — Finds the IMAP server of an email address: `GUARD_IMAP_HOSTS`, known providers, MX record, then `mail.<domain>`. Null means no password access: `isMicrosoft()` mailboxes go through MicrosoftMailService, Proton is unsupported
- **LanguageLoader** (`app/Utils/LanguageLoader.php`) — Laravel's translation loader, with the panel's changes laid over `lang/`
- **GeneratorUtils** (`app/Utils/GeneratorUtils.php`) — Cryptographically secure numeric code generation

### Frontend

Blade, Tailwind v4 and Alpine, bundled by Vite; nothing is loaded from a CDN.

- **Layouts** (`resources/views/layouts/`): `panel` (store and super admin), `customer`, both on `base`. Error pages use `errors/layout`.
- **Components** (`resources/views/components/`): `x-field`, `x-icon`, `x-cover`, `x-game`, `x-copy-button`, `x-delete-button`... Look here before writing markup. Colours and component classes (`btn`, `card`, `split-card`, `data-table`) are in `resources/css/app.css`.
- **JavaScript:** no inline handlers (`onclick` etc.; a test checks this). Simple behaviour comes from `data-*` attributes in `resources/js/app.js` (`data-copy`, `data-confirm`, `data-once`, `data-autosubmit`, `data-filter`). Larger parts are the Alpine components `codeBox`, `keyGenerator`, `accountForm` and `microsoftMailbox`, which get their options through `{{ Js::from($options) }}`.
- In Blade write `x-on:error`, not `@error`: the short form is a Blade directive.

### Themes

`App\Enums\Theme` lists the themes: `plain`, `stage`, `arena`, `showcase`. They change only the customer pages; the panel always looks the same. A store may have its own (`stores.theme`), used only while the super admin allows it.

- Each theme has the views `home`, `store`, `account` and `code-box` in `resources/views/themes/{theme}/`. `CustomerController::themed()` picks them. All other customer pages are shared and get their look from the stylesheet, so style them with the classes in `app.css` and the colour tokens, not with fixed colours.
- `resources/css/themes/{theme}.css` is loaded after `app.css`, on pages of that theme only, and overrides its tokens; `plain` has no file. A utility class in a view beats component CSS.
- Parts that are the same in every theme are in `resources/views/includes/` (`account-logins`, `account-summary`, `game-tabs`, `store-nav`...). Put behaviour there, never in one theme only.
- Motion off (`$look->motion`, `data-motion="off"` on `<html>`) means nothing moves by itself: slides, the ticker and video covers. New movement must respect it and `prefers-reduced-motion`.
- Accent colours are a fixed list with a readable text colour (`ink`) and a `highlight` for text on the ground. `ThemeTest` checks their contrast and opens every customer page in every theme.
- A new theme needs: a case in the enum, the four views, the stylesheet in `vite.config.js`, a 1080×600 picture in `public/images/themes/`, and its name and description in every `lang/*.json`.

### Languages

The English text is the key: `__('Add account')`. There is no `lang/en.json`; `lang/tr.json` is the list of all texts. `config('guard.locales')` lists the shipped languages. Every new text needs an entry in each `lang/*.json`, and unused entries must go: `LanguageTest` checks both. Validation messages are in `lang/{locale}/validation.php`. Numbers and dates go through `App\Utils\Format`.

`README.md` has a translation in `docs/readme/README.{locale}.md` for every shipped language, with the same structure. Change them together.

The super admin edits texts and adds languages under `/superadmin/languages` (`LanguageController`). The changes are stored in the `languages` table and never written to `lang/`, so an update does not conflict with them.

Arabic runs right to left: `<html dir>` is set in `layouts/base`. Use the logical classes (`ms-`, `me-`, `ps-`, `pe-`, `start-`, `end-`, `text-start`, `text-end`), not `ml-`, `left-` or `text-left`.

### Routing

Web routes are in `routes/web.php`; API routes are in `routes/api.php` (both registered in `bootstrap/app.php`). API routes are prefixed `/api` automatically by Laravel and have no CSRF protection. Public customer routes have no middleware. Store admin routes use `admin.auth`. Super admin routes use `['admin.auth', 'superadmin.auth']` under the `/superadmin` prefix. A `Route::fallback` catches all unknown web URLs and renders a 404.

**Note:** `/api/steam-search` and `/api/steam-login` (Steam store proxies for the account form) are defined in `web.php` — not `api.php` — and therefore have CSRF protection and session access.

The code endpoint (`/customer/get-code` with `login` and `type`) answers with JSON (`code`, `remaining_seconds`, `codes_left` or `error`). `/api-docs` renders `docs/api.md` (or `docs/api.tr.md`).

**Route ordering is critical:** The `/{slug}` wildcard route captures any single-segment path, so all static public routes (`/account-details`, `/game-select`, `/customer/report`, `/dealer-application`) must be declared **before** `/{slug}` in `web.php`. Adding new public routes after the wildcard will silently break them.

## Conventions

- Models, tables and foreign keys follow Laravel naming conventions; use the Eloquent relations instead of querying by `store_id` by hand
- Inside Alpine attributes print values with `@js()` or `Js::from()`, never a bare `{{ }}`
- Encrypted fields use Laravel's `encrypted` cast (requires `APP_KEY`)
- Turkish comments throughout the codebase
- No REST resource controllers — custom method names
- Validation goes to form requests in `app/Http/Requests/`; a single-field check may stay in the controller
- **Never leave `dd()` calls in production**
