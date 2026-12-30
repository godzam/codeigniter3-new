# CodeIgniter 3 Starter — PHP 8.3+, HMVC, DevelBar

![CI](https://github.com/godzam/codeigniter3-new/actions/workflows/ci.yml/badge.svg)
![PHP](https://img.shields.io/badge/PHP-8.3%E2%80%938.6-777bb4)
![License](https://img.shields.io/badge/license-MIT-blue)

A ready-to-run [CodeIgniter 3](https://codeigniter.com/userguide3/) starting point for people who want a **classic, lightweight PHP MVC framework** without fighting PHP 8 deprecation warnings, and without spending a few days wiring up modules, auth, a dev toolbar, and modern tooling by hand.

If you've ever done a fresh CodeIgniter 3 install on PHP 8.2+ and immediately seen a wall of `Deprecated: Creation of dynamic property` warnings — this fixes that, then builds out everything a real project ends up needing on top: modular code organization, login/registration, database migrations, static analysis, and a CI pipeline that actually proves it all works.

## Table of contents

- [What's included](#whats-included)
- [Requirements](#requirements)
- [Quick start](#quick-start)
- [Project structure](#project-structure)
- [Working with HMVC modules](#working-with-hmvc-modules)
- [Template & theming](#template--theming)
- [Authentication](#authentication)
- [Accounts & e-mail (verification, password reset, Google)](#accounts--e-mail-verification-password-reset-google)
- [Roles & permissions](#roles--permissions)
- [Tables (DataTables, server-side)](#tables-datatables-server-side)
- [CRUD generator](#crud-generator)
- [REST API generator](#rest-api-generator)
- [Menu builder & page builder](#menu-builder--page-builder)
- [Login security & audit log](#login-security--audit-log)
- [Exports](#exports)
- [Big data & several servers](#big-data--several-servers)
- [One-click installer](#one-click-installer)
- [Cloudflare Turnstile](#cloudflare-turnstile)
- [Error handling](#error-handling)
- [CLI console (migrations & seeders)](#cli-console-migrations--seeders)
- [DevelBar](#develbar)
- [Code quality tooling](#code-quality-tooling)
- [Docker](#docker)
- [Troubleshooting](#troubleshooting)
- [PHP 8.2+ compatibility notes](#php-82-compatibility-notes)
- [Contributing](#contributing)
- [License & credits](#license--credits)

## What's included

| | |
|---|---|
| **PHP 8.3–8.6 compatible** | CodeIgniter 3's "super object" pattern attaches things like `config`, `benchmark`, and the database driver to controllers/loader/router as properties at *runtime*, which PHP 8.2+ deprecates. This starter declares that pattern explicitly allowed (`#[\AllowDynamicProperties]`) across every core class that needs it, so nothing warns. |
| **HMVC (Modular Extensions)** | Instead of one flat `application/controllers` + `application/models` + `application/views`, group each feature into its own self-contained module: `application/modules/blog/{controllers,models,views}`. Modules can even call each other. A working example ships in `application/modules/example/`. |
| **Bootstrap 5 template & theming** | Public, auth, and admin layouts (Bootstrap 5.3, Bootstrap Icons, SweetAlert2 — all vendored, no CDN). An admin **Settings** page controls the primary/secondary colors, light/dark/auto mode, corner roundness, font, sidebar and navbar style, app name and logo — stored in the database, with a live preview. |
| **Roles & permissions (RBAC)** | Create, edit and delete roles from the admin UI, and tick which permissions each one holds. Permissions are declared per module (`module.action`) and checked with `can()` / `require_permission()`. `super_admin` is the built-in top role: every permission, can't be edited, deleted or created again. |
| **CRUD generator** | Admin → Generator (super admin) turns a form into a working module: a table, a server-side list, add/edit in a modal, delete, per-module permissions and a menu entry. Choose which of add / edit / delete the module has, per-field validation, uploads with compression, and optional CSV / Excel / PDF export. |
| **REST API generator** | Tick what a generated module offers over the API and it has JSON endpoints, API keys with their own limits, and documentation with examples and a "Try it" form at `/api/docs` (plus OpenAPI for Postman). |
| **Server-side DataTables** | Search, sort and paging happen in SQL, mobile first, counting capped for big tables. One helper for every list. |
| **Login security & audit log** | 5 wrong passwords block the IP address and the account for 1 hour, 3 blocks in a row for 1 day; admins (or the console) lift blocks. Every add / edit / delete, sign-in and block is written to a read-only audit log with the content, secrets hidden. |
| **Accounts & e-mail** | Optional e-mail verification, "Forgot password?" and Sign in with Google (OpenID Connect with PKCE), all off until switched on in Settings. One-time links are random and stored hashed. |
| **Menu builder & page builder** | Build the admin sidebar (links, dropdowns, sections, an icon picker) and public pages from blocks at `/page/{address}`, without editing code. Text is sanitised; raw HTML needs its own permission. |
| **One-click installer** | `/install` creates the database, runs the migrations, saves the settings and the first super admin. |
| **Built to grow** | Shared sessions and cache (database or Redis), real client IP behind a load balancer, `/health/ready`, a migration lock, log retention (`console prune`), stderr logging, and limits that keep big exports and lists cheap. See [Big data & several servers](#big-data--several-servers). |
| **Cloudflare Turnstile** | Optional CAPTCHA on the login and register forms, switched on and configured from Settings → Security (site key, secret key, per-form switches, widget theme and size). Fails closed if Cloudflare can't be reached. |
| **Authentication** | Email/password register, login, and logout (`application/modules/auth`), password hashing, session-backed `is_logged_in()`/`require_login()`/`require_role()` helpers, and login blocking per IP address and per account. Not a full framework — a real, working starting point for your own auth. |
| **Database migrations & seeders** | CI3's built-in `Migration` library, enabled and wired to a CLI runner, plus a small seeder pattern CI3 doesn't ship with (`application/seeds/`). |
| **DevelBar** | A toolbar docked to the bottom of the page (development only) showing benchmarks, database queries, session data, loaded config, and a per-view memory breakdown. |
| **`.env` support** | Optional — every setting that reads from it has a hardcoded fallback, so nothing breaks if `.env` doesn't exist. |
| **Security defaults** | CSRF protection on, a conservative security-headers hook (CSP, X-Frame-Options, etc.), rate limiting available for any endpoint that needs it (shared across servers with `CACHE_DRIVER=redis`). |
| **Static analysis & style** | PHPStan (level 3, scoped to code this project owns) and PHP-CS-Fixer (PSR-12), both wired as `composer` scripts and in CI. |
| **Tests** | PHPUnit for the application layer — real unit tests plus HTTP-level feature tests that boot the app as a subprocess — separate from CodeIgniter's own framework test suite in `tests/`. |
| **Custom error handling** | CI4/Laravel-style: a detailed exception page in development (stack trace with code snippets, request data, editor links), clean per-status-code error pages in production instead of a blank screen, JSON errors for API requests, and `abort(404)` / `abort_if()` / `abort_unless()` helpers. |
| **Structured logging** | An opt-in Monolog-backed `Logger` library alongside CI3's native `log_message()`, for when you want multiple handlers or structured context. |
| **`/health` endpoints** | `/health` (alive) and `/health/ready` (real query, shared cache, writable folders) as JSON for load balancers and uptime monitors. |
| **Docker** | `Dockerfile` + `docker-compose.yml` (app + MySQL + phpMyAdmin, and Redis with `--profile ha`) for a one-command local environment. |
| **CI** | GitHub Actions: boots the app and hits real routes and runs PHPUnit on PHP 8.3, 8.4, 8.5 and 8.6, plus PHPStan and CS-Fixer. Dependabot keeps dependencies current. |

None of the vendored pieces are exotic — HMVC and DevelBar are the same libraries ([wiredesignz HMVC](https://github.com/5112n4/wiredesignz-codeigniter-modular-extensions) + [DevelBar](https://github.com/JCSama/CodeIgniter-develbar)) that have powered plenty of CodeIgniter 3 apps for years — just vendored in, patched for current PHP, and verified working together, with modern tooling and a real (if minimal) auth system layered on top.

## Requirements

- **PHP 8.3 or newer** (CI tests 8.3, 8.4, 8.5 and 8.6), with the `zip` extension for Excel exports
- **[Composer](https://getcomposer.org/)** — only if you install from Git or want to develop the starter itself. The [release ZIP](#quick-start) already contains the packages
- A web server (Apache, Nginx, [Laragon](https://laragon.org/), [XAMPP](https://www.apachefriends.org/)) — or nothing at all, PHP's built-in server works fine for local development
- MySQL/MariaDB, or any other database CodeIgniter 3's Query Builder supports — needed for auth/migrations; the homepage and `/example` module work without one

New to CodeIgniter? The [official CI3 user guide](https://codeigniter.com/userguide3/) is still the best reference for the parts of the framework this starter doesn't change (routing, Query Builder, form validation, etc.) — everything here is additive.

## Quick start

1. **Get the code.** Pick one:

   **Release ZIP, no Composer needed:** download [codeigniter3-new.zip](https://github.com/godzam/codeigniter3-new/releases/latest/download/codeigniter3-new.zip), unzip it and put the contents in your web server's folder. The PHP packages (`vendor/`) are inside, for PHP 8.3, 8.4, 8.5 and 8.6. Do not use GitHub's green **Code → Download ZIP** button or the "Source code" files on the release page: those do not contain `vendor/`.

   **From Git, with Composer:**
   ```bash
   git clone https://github.com/godzam/codeigniter3-new.git my-app
   cd my-app
   composer install
   ```

2. **Set up the database** — the easy way, or by hand.

   **The easy way:** run the app (step 3), open the home page and press **Install now**. One form creates the database if it does not exist, saves the connection in `application/config/database.php` if there is none (or it does not work), runs every migration, saves your application name, creates your **super admin** account and signs you in. In Laragon the defaults (server `localhost`, user `root`, empty password) work as they are. See [One-click installer](#one-click-installer).

   **By hand** (also fine; skip it if you are just poking around — the homepage and `/example` module don't need a database; auth, migrations, and `/health` do):
   ```bash
   cp application/config/database.php.example application/config/database.php
   cp .env.example .env
   ```
   Edit `.env` with your DB credentials, or edit `application/config/database.php` directly — both work, `.env` just avoids editing a tracked-in-spirit config file. Then create the database and run:
   ```bash
   php index.php console migrate
   php index.php console seed
   ```
   The seeder creates a default admin (`admin@example.com` / `password`) so there's something to log in with — **change or remove that before deploying anywhere real.**

3. **Run it.** Pick one:

   - **Built-in PHP server** (fastest way to try it out, no Apache/Nginx setup needed):
     ```bash
     php -S localhost:8000
     ```
     Then open http://localhost:8000

   - **Apache/Nginx/Laragon/XAMPP** — point your web server's document root at this project's root folder (the one `index.php` lives in). A root `.htaccess` handles clean URLs already (needs `mod_rewrite`).

   - **Docker** — see [Docker](#docker) below.

4. **(Optional) Set your base URL.** If you're not using the built-in server on `localhost`, set `$config['base_url']` in `application/config/config.php` — otherwise CodeIgniter will auto-detect it, which usually works fine for local dev.

5. **Confirm it's working.** You should see the default CodeIgniter welcome page, with DevelBar docked at the bottom (development mode is on by default). Visit `/example` for a working HMVC module, `/register` to create an account, and `/health` for the JSON status check.

That's it — you're up and running. See [CONTRIBUTING.md](CONTRIBUTING.md) if you plan to extend this yourself.

## Project structure

```
application/
  config/
    database.php.example    — copy to database.php and fill in your credentials
    production/              — example of CI3's environment-specific config overrides
    app_settings.php         — the settings schema (fields on the Settings page)
    permissions.php          — core permissions (modules add their own)
    menu.php                 — admin sidebar items (the menu builder adds to them)
    routes.php               — short URLs for the modules
    email.php, redis.php     — mail and Redis settings, read from .env
  core/
    MY_Loader.php, MY_Router.php — HMVC + per-view memory tracking for DevelBar
    MY_Exceptions.php          — the error pages
    MY_Log.php                  — log_message() to stderr with LOG_CHANNEL=stderr
  controllers/
    Console.php              — CLI-only: migrate, seed, unblock, prune, mailtest
    Health.php                — GET /health and /health/ready
  helpers/
    auth_helper.php           — is_logged_in(), current_user(), can(), require_permission(), google_login_button() ...
    theme_helper.php           — theme CSS variables, asset_url(), flash(), menu_items(), menu_href()
    datatable_helper.php       — datatable_table()
  views/layouts/                — public / auth / admin layouts
  libraries/
    Settings, Template, Turnstile — settings, layouts, CAPTCHA
    Rbac                          — current role, permission checks, role/user data access
    Datatable                      — server-side DataTables (paging, search, sort, export chunks)
    Crud_store, Crud_rules         — the CRUD generator's storage and validation rules
    Crud_records, Apikeys           — saving records (admin and API alike), API keys
    Loginguard, Ratelimiter        — login blocking, fixed-window rate limiting
    Audit                           — the audit log (created / updated / deleted / event)
    Mailer, Accountlinks, Usertokens — e-mail, the verification and reset links, their tokens
    Sharedcache                      — cache shared between servers (file / redis / memcached)
    Installer, Seeder, Logger        — one-click install, seeders, opt-in Monolog
  hooks/
    SecurityHeaders.php          — CSP, X-Frame-Options, etc.
  migrations/                     — CI3 migrations (enabled)
  seeds/                           — seeder classes
  modules/
    example/                       — working reference HMVC module, safe to delete
    auth/                            — register / login / logout, e-mail links (Account), Google (Google_auth)
    dashboard/, settings/, users/, roles/ — landing page, Settings, user list, roles + permission matrix
    api/                                — REST API of the generated modules, API keys, /api/docs
    generator/, crud/                 — the CRUD generator (super admin) and the pages it makes (/admin/c/{key})
    security/, audit/                  — blocked IPs/users, audit log viewer
    menus/, pages/                      — menu builder, page builder
    install/                            — the /install wizard
  src/                                — Composer-autoloaded App\ namespace: plain, unit-tested PHP (Auth, Audit, Crud,
                                        DataTables, Export, Install, Menus, Page, Security, Settings, Theme ...)
  third_party/
    MX/                                — HMVC (Modular Extensions) library
    DevelBar/                           — dev toolbar
system/
  core/*.php, database/DB_driver.php, libraries/Driver.php
                                         — patched with #[AllowDynamicProperties] for PHP 8.2+
assets/                                  — css/, js/ and vendor/ (Bootstrap, Bootstrap Icons + icons.json, SweetAlert2, DataTables)
tests-app/                               — PHPUnit for application code (not CI3's own tests/)
phpstan.neon.dist, .php-cs-fixer.dist.php — static analysis / style config
Dockerfile, docker-compose.yml            — containerized dev environment
```

Everything else (`application/models`, `application/views`, `application/helpers`, etc.) works exactly like a normal, unmodified CodeIgniter 3 install — this starter only *adds* capability, it doesn't take anything away.

## Working with HMVC modules

`application/modules/example/` is a working, runnable reference — visit `/example` and read its three files:

- `controllers/Example.php`
- `models/Example_model.php`
- `views/index.php`

It deliberately doesn't touch the database, so it works right after clone with zero setup. Copy its layout to start a real module:

```
application/modules/blog/
  controllers/Blog.php
  models/Blog_model.php
  views/index.php
  config/                 (optional: routes.php, autoload.php, etc.)
```

```php
<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Blog extends MX_Controller
{
    public function index()
    {
        $this->load->view('index');
    }
}
```

A few things worth knowing:

- Hitting `/blog` routes straight to the module controller — no extra routing config needed.
- Call one module from another (or from inside a view) with `Modules::run('blog/index')`, or `$this->load->module('blog')` to load it as an object and call its methods directly.
- Cross-module loading works too: `$this->load->model('blog/blog_model')` loads a model that lives in a *different* module.
- A model that queries the database needs to load it itself — see `application/modules/auth/models/User_model.php`'s constructor for the pattern (don't rely on the caller remembering to pass a connect flag).
- Delete `application/modules/example/` once you don't need the reference anymore — it's a teaching example, not something meant to ship in a real app.

See [`application/third_party/MX/Controller.php`](application/third_party/MX/Controller.php) for the full API (autoloading per-module, view partials, etc.), or the [upstream fork's docs](https://github.com/5112n4/wiredesignz-codeigniter-modular-extensions) for the original write-up.

## Template & theming

Pages are written as plain content views and wrapped in a layout:

```php
// in any controller (inside a module, 'index' resolves to that module's view first)
$this->template
    ->set_title('Users')
    ->set_breadcrumbs(['Home' => '', 'Users' => null])
    ->render('index', ['users' => $users], 'admin');   // 'public' | 'auth' | 'admin'
```

| Layout | For | Look |
|---|---|---|
| `public` | the website | top navbar, container, footer |
| `auth` | login, register, forgot password | centered card |
| `admin` | everything behind login | sidebar, top bar with breadcrumbs, user menu |

They live in `application/views/layouts/`; edit them freely. Add a sidebar item in `application/config/menu.php`:

```php
array('label' => 'Users', 'icon' => 'bi-people', 'url' => 'users', 'role' => 'admin'),
```

### The Settings page

Log in as an admin and open **/admin/settings** (run `php index.php console migrate` first so the `settings` table exists). Out of the box:

- **General** — application name, tagline, logo, footer text
- **Login page** — headline, description, up to five highlights and an optional background image for the login / register screens
- **Appearance** — primary and secondary color, default color mode (light / dark / auto), whether visitors get a light/dark switch, corner roundness, font
- **Layout** — full-width content, compact sidebar, navbar filled with the primary color

Hover/active shades, subtle backgrounds, readable text color, and the dark-mode variants are derived from the two colors you pick, so any color works. The panel on the right previews your changes before you save. Every setting has a default, so the site renders normally before a database exists.

**Add your own settings** — declare the field in `application/config/app_settings.php` and it appears in the form, validated, with no other code:

```php
$config['app_settings']['general']['fields']['support_email'] = array(
    'label' => 'Support email', 'type' => 'text', 'default' => '',
);
```

Types: `text`, `textarea`, `color`, `select`, `switch`, `number`, `password` (stored as plain text — for third-party keys, not user passwords). Read a value anywhere with `$this->settings->get('support_email')` or `app_setting('support_email')` in a view. A module can register its own group with `$this->settings->register('blog', [...])`.

### Look & feel

The login and register pages are a split screen: a brand panel (colored from your primary color, or a photo you set under *Login page*) next to the form; on phones the panel becomes a header above the form. The admin has a sidebar with section headings, a tinted active item and a user card (it becomes an off-canvas drawer on phones), a sticky top bar with an avatar menu, and a dashboard with a greeting, real numbers, the last 14 days of sign-ups, recent users and shortcuts, all depending on what the signed-in role may see.

- **Menu sections** — put `array('section' => 'Access')` in `application/config/menu.php` before the items it groups; a heading disappears when none of its items is visible to the user.
- **Avatars and brand** — `user_avatar($name)` and `brand_mark()` (theme helper) print the initials avatar and the logo / first-letter tile.
- **Page subtitle** — `$this->template->set_subtitle('...')` adds a line under the page title.
- **Pills** — `<span class="pill pill-primary">` (also `-secondary`, `-danger`, `-success`, `-warning`) for soft status badges.
- The font is Inter, served from `assets/vendor/inter/` (no external requests). Colors, radius and dark mode all follow *Settings → Appearance*.

### SweetAlert2

Loaded on every layout and themed to match the current color mode:

```php
flash('success', 'Saved!');            // in a controller, shown as a toast after the redirect
```
```js
App.toast('success', 'Done');          // from JavaScript
App.confirm({title: 'Delete it?'}).then(r => r.isConfirmed && ...);
```
```html
<a href="/users/5/delete" data-confirm="Delete this user?">Delete</a>     <!-- asks first -->
<form method="post" data-confirm="Send the invoice?">...</form>
```

### Content-Security-Policy and inline scripts

Outside `development`, `application/hooks/SecurityHeaders.php` sends a strict CSP with a per-request nonce, so an inline `<script>`/`<style>` only runs if it carries that nonce, and inline event handlers (`onclick="..."`) never run. The layouts already comply; in your own views:

```php
<script<?php echo csp_nonce_attr() ?>>/* inline code */</script>   <!-- or move it to assets/js/ -->
<button data-toast="success|Saved!">…</button>                      <!-- instead of onclick -->
```

`style="..."` attributes are allowed. Development keeps `'unsafe-inline'` (DevelBar needs it), so a missing nonce only shows up in production — test with `CI_ENV=testing` (same policy, no environment config overrides).

### Assets

Bootstrap, Bootstrap Icons, and SweetAlert2 are vendored in `assets/vendor/` (no CDN, works offline) — to upgrade one, replace its folder with the new release's files. Your own CSS/JS go in `assets/css/app.css` and `assets/js/app.js`. `asset_url('css/app.css')` adds a cache-busting `?v=` so edits show up immediately.

## Authentication

`application/modules/auth` is a minimal but real email/password system:

- `GET`/`POST /register`, `GET`/`POST /login`, `GET /logout` (short URLs — see `application/config/routes.php`)
- Passwords hashed with `password_hash()`/`password_verify()`
- Wrong passwords are counted per IP address and per account and lead to a temporary block (see [Login security & audit log](#login-security--audit-log)); if the security tables are missing it falls back to 5 attempts per 60 seconds per IP (`application/libraries/Ratelimiter.php`)
- A single `role` column on `users` (new sign-ups get the default role; the seeded and installer-created account is `super_admin`); what a role may do is set on the Roles page
- Optional e-mail verification, password reset and Google sign-in: see [Accounts & e-mail](#accounts--e-mail-verification-password-reset-google)

Use it from any controller via `application/helpers/auth_helper.php` (autoloaded — no `$this->load->helper()` needed):

```php
require_login();               // redirect to /login if not authenticated
require_role('admin');         // require_login() + 403 if the role doesn't match
is_logged_in();                // bool
current_user();                // array or null: id, name, email, role
has_role('admin');             // bool
```

The `users` table comes from `application/migrations/20260813120000_create_users_table.php` — run `php index.php console migrate` to create it. Login and registration live in `Auth.php`; the e-mail-link flows are in `Account.php` and Google in `Google_auth.php` (same module). Extend those for anything beyond that.

## Accounts & e-mail (verification, password reset, Google)

Three optional features, all **off by default** and switched on under **Settings → Accounts & e-mail**. Run `php index.php console migrate` first (it adds `users.email_verified_at`, `users.google_sub` and the `user_tokens` table; every existing user counts as confirmed).

**E-mail.** Configure delivery in `.env` (nothing secret lives in the config file):

| `.env` | |
|---|---|
| `MAIL_PROTOCOL` | `mail` (PHP's `mail()`, default), `smtp`, `sendmail`, or `log` (development only: writes each message to `application/logs/mail-DATE.log` instead of sending, so you can click the links; refused in production) |
| `SMTP_HOST`, `SMTP_PORT` (587), `SMTP_USER`, `SMTP_PASS`, `SMTP_CRYPTO` (`tls`/`ssl`) | for `smtp` |
| `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME` | defaults for the sender (Settings overrides them) |

Check it with `php index.php console mailtest you@example.com`. A failed send is logged and never breaks or reveals anything on the page.

**Require e-mail verification.** New accounts are not logged in; they get a link (valid 3 days) and must confirm before they can log in. Someone who knows the password but has not confirmed is told so, and can ask for a new link; a wrong password gets the usual message, so nothing leaks. The link opens a page with a button (a mail scanner that "visits" links cannot use it up) and does not log anybody in. With the setting off, new accounts are confirmed from the start and logged in as before.

**Forgot password.** A link on the login page e-mails a reset link valid for **1 hour**. The answer is identical whether or not the address has an account; asking is limited to 5 per hour per IP address and 3 per hour per address; Turnstile applies if it is on (Settings → Security). The new password must be 8+ characters; the link works once, a newer request cancels an older link, and the person logs in afterwards (no automatic login). Pages whose address holds a token are `no-store` with `Referrer-Policy: no-referrer`.

**Sign in with Google.** Create an OAuth client of type *Web application* in the Google Cloud console, add the redirect URI `https://your-site/google/callback` exactly, and paste the client ID and secret into Settings (or `GOOGLE_CLIENT_ID` / `GOOGLE_CLIENT_SECRET` in `.env`). The flow is OpenID Connect's authorization-code flow with `state`, `nonce` and PKCE; the sign-in session is single use and expires after 10 minutes. Only addresses Google marks as verified are accepted. Who gets in: an account already linked to that Google id; else the account with the same address, which is then linked (if that account never confirmed its address, its password is also replaced by a random one, so whoever registered it first loses their way in); else a new account with the default role. Accounts blocked by the login-security module cannot use Google to get around the block.

How the links are kept safe: tokens are 32 random bytes (64 hex characters), only their SHA-256 hash is stored, they are single use (an atomic `UPDATE ... WHERE used_at IS NULL`), and `console prune` deletes old ones. Known limit: when the mail server is slow, the response time of "forgot password" can hint whether an address has an account; use a local mail relay or a queue if that matters to you.

## Roles & permissions

Each user has **one role**; each role holds a set of **permissions**. Both are managed in the admin area (sidebar → **Roles** and **Users**), not in code.

- **Roles are free-form.** Create, rename, describe and delete them on **/admin/roles**. A role's *key* (e.g. `content_editor`) is fixed when it is created, because users are linked to it; everything else can be edited any time.
- **`super_admin` is the top role.** It is built in, always holds every permission (including ones added later), and **cannot be created again, edited or deleted**. Anyone below it is up to you. There must always be at least one super admin, and only a super admin can grant, take away, or change the `super_admin` role.
- **One role is the default**, given to new sign-ups (set it with the switch on the role form). It can't be deleted, and a role that still has users can't be deleted either: move them first.
- **Admins can't escalate.** Someone with `roles.edit` can only tick or untick permissions they hold themselves (the others show greyed out, and the server ignores them), and nobody but a super admin can change their own role.
- **Module permissions.** Every generated module registers its own (`<key>.view`, `.create`, `.edit`, `.delete`, and `.export` when it offers exports) the moment it exists, and only the ones the module actually has are listed. A few permissions (`pages.html`, raw HTML in pages) are deliberately left out of the `admin` role, even on a fresh install, because they are as powerful as a developer's access.
- **Changes apply immediately.** The role is read from the database on every request, so editing a role or reassigning a user takes effect on their next click, with no re-login.

### Using permissions in code

A permission is `module.action`. Declare the ones your module checks in `application/modules/<module>/config/permissions.php` (the starter's own are in `application/config/permissions.php`):

```php
$config['permissions']['blog'] = array(
    'label' => 'Blog',
    'icon' => 'bi-journal-text',
    'permissions' => array(
        'view'   => 'See posts in the admin',
        'edit'   => 'Create and edit posts',
        'delete' => 'Delete posts',
    ),
);
```

They appear on the Roles page automatically. Then check them:

```php
require_permission('blog.edit');      // top of a controller method: login page for guests, 403 for the rest

<?php if (can('blog.delete')): ?> …   // in a view
```

and gate a sidebar item with `'permission' => 'blog.view'` in `application/config/menu.php`. Prefer permissions to role names in code: `has_role('editor')` still works (and passes for a super admin), but roles are created and renamed by admins while `blog.edit` always means the same thing.

### Upgrading an existing install

`php index.php console migrate` creates the `roles` and `role_permissions` tables with three starting roles — `super_admin`, `admin` (every permission) and `user` (none, the sign-up default) — and keeps every user working:

- anyone who was an `admin` becomes a **`super_admin`**, so nobody loses access (the old `admin` was the only privileged role);
- any other role name already on a user becomes a role of its own, with no permissions, ready for you to configure.

The seeded `admin@example.com` is a `super_admin`.

## Tables (DataTables, server-side)

Every list in the app is a server-side DataTable: paging, search and sorting run in SQL, so a table with a million rows costs the same as one with ten. On phones the controls stack, the pager shortens, and columns that don't fit fold into an expandable row (tap the arrow). Use this for **all new tables**; it is wired up so a list is about 20 lines.

In the view:

```php
<?php echo datatable_table('orders-table', 'admin/orders/data', [
    ['Order',  ['priority' => 1]],                     // lower priority number = hidden last on small screens
    ['Status', ['priority' => 3]],
    ['Total',  ['priority' => 2, 'class' => 'text-end']],
    ['',       ['priority' => 1, 'orderable' => false, 'class' => 'text-end']],   // actions
]) ?>
```

In the controller (plus a route such as `$route['admin/orders/data'] = 'orders/orders/data';`, guarded like the page itself):

```php
public function data()
{
    require_permission('orders.view');

    $this->datatable
        ->from(function ($db) { $db->from('orders o'); })     // FROM / JOIN / WHERE
        ->select('o.id, o.number, o.status, o.total')
        ->column('order',  'o.number')                       // same order as the <th>s
        ->column('status', 'o.status')
        ->column('total',  'o.total', false)                 // sortable, not searched
        ->column('actions', null)                            // computed, neither
        ->default_order(['o.id DESC'])
        ->respond(function ($row) {                          // one row => cells (HTML, escape user data!)
            return [
                'order'  => htmlspecialchars($row['number']),
                'status' => htmlspecialchars($row['status']),
                'total'  => number_format($row['total'], 2),
                'actions' => '<a class="btn btn-sm btn-outline-secondary" href="'.site_url('admin/orders/'.(int) $row['id']).'">View</a>',
            ];
        });
}
```

The request is whitelisted (`App\DataTables\Params`): columns are picked by index from the list you declared, the page size is capped at 100, and typed `%`/`_` match literally. The search box matches every word against any searchable column (`ann admin` finds Ann with the admin role). DataTables, jQuery and the Responsive extension are vendored under `assets/vendor/` and only loaded on pages that print a table.

**Mobile first.** The layouts and `assets/css/app.css` are written for phones first and widened with `min-width` media queries: the admin sidebar is an off-canvas drawer below 992px (hamburger, backdrop, Esc to close), touch targets are at least 40px, form fields stay 16px so iOS doesn't zoom, and nothing may scroll the page sideways. Keep it that way: add new rules for the small screen first, then `@media (min-width: ...)` for larger ones.

## CRUD generator

**Admin → Generator** (super admin only) turns a form into a working module: you name a table and its fields, and get

- the table, created for you (`id`, your fields, `created_at`, `updated_at`),
- a list at `admin/c/<key>` as a server-side DataTable (search, sort, paging, mobile layout),
- add / edit in a modal (full screen on phones) and delete with a confirmation,
- permissions per module (`<key>.view`, `.create`, `.edit`, `.delete`, and `.export` when exports are on) that show up on the Roles page the moment the module exists, and a sidebar entry for whoever may view it,
- a choice of **what the module can do**: tick any of Add / Edit / Delete (viewing is always there), so a module can be add-only, edit-only, read-only, ... — see below,
- optionally, **Export** to CSV, Excel and PDF (tick the formats when you create the module; off by default, see [Exports](#exports)).

The `admin` role is granted the new permissions automatically; give other roles access on the Roles page.

**Two layers of control.** The module's *actions* (Generator → "What can be done with the records") decide what exists at all: an action that is switched off is a 404 for everybody, `super_admin` included, its button and column disappear, and its permission is not shown on the Roles page. The *permissions* then decide, per role, who may use what is left. Editing the module later keeps the two in step: a permission that no longer exists is removed from every role, a new one is given to the `admin` role. Modules made before this setting keep all three actions.

**Who can do what.** `super_admin` is for the developers: only they see the Generator (there is deliberately no permission that could hand it out), and other users never see `super_admin` accounts or the role. `admin` is the highest role for everyone else and uses the modules you generate.

| Input | Stored as | Notes |
|---|---|---|
| Text, Text area | `VARCHAR(255)` / `TEXT` | max length, required, unique |
| Number | `BIGINT` or `DECIMAL(15,2)` | whole numbers or 2 decimals, min / max |
| Email, Date | `VARCHAR(190)` / `DATE` | validated |
| Password | hash in `VARCHAR(255)` | min length; never shown; empty on edit keeps the old one |
| Dropdown, Radio, Multi select | value (multi: JSON list) | choices typed in (`value\|label` per line) **or read from another table** (value + label column) |
| Image upload | path in `VARCHAR(255)` | max size, allowed types, resized to a max width and re-encoded at a set quality (GD) |
| File upload | path in `VARCHAR(255)` | max size, allowed extensions |

### Validation rules

Each text, text area, number, email and date field has a **Validation rules** panel in the builder. A field is already checked for its type (a number is a number, an email looks like one), for *Required*, *Unique*, max length and min / max; rules add to that. Pick as many as you need; the first one that fails shows its message in the form.

| Kind | What it is |
|---|---|
| **CodeIgniter rules** | The real `CI_Form_validation` rules, chosen from a list and run by CodeIgniter itself, with CodeIgniter's messages (`system/language/<language>/form_validation_lang.php`): `min_length`, `max_length`, `exact_length`, `alpha`, `alpha_numeric`, `alpha_numeric_spaces`, `alpha_dash`, `numeric`, `integer`, `decimal`, `is_natural`, `is_natural_no_zero`, `greater_than`, `greater_than_equal_to`, `less_than`, `less_than_equal_to`, `valid_url`, `valid_emails`, `valid_ip`, `valid_base64`, plus `matches` / `differs` against another field of the module. Only rules that make sense for the input type are offered. (Required and unique are checkboxes, not rules.) |
| **Matches a pattern** | A regular expression typed in the builder, with delimiters: `/^[A-Z]{3}-\d{4}$/`. It is checked when you save the module, so a broken pattern never reaches a form. |
| **Custom rules from code** | Anything else: register a PHP function in `application/config/crud_rules.php` (or `application/modules/<module>/config/crud_rules.php`) and it appears in the list. |

Every rule can have its own **error message**; `{field}` is replaced by the field's label and `{param}` by the rule's value. Rules only run when the field has a value (an empty optional field is fine), and they run on the server for every request, so a hand-made POST is checked the same way as the form.

Registering your own rule:

```php
// application/config/crud_rules.php
$config['crud_rules']['starts_with'] = array(
    'label'   => 'Starts with ...',                    // shown in the builder
    'param'   => 'text',                               // none | number | text : what the builder asks for
    'types'   => array('text'),                        // input types it fits (default: text, textarea, number, email, date)
    'message' => 'The {field} field must start with {param}.',
    'rule'    => function ($value, $param, array $input) {
        return strncmp($value, $param, strlen($param)) === 0;   // true = valid, false = use 'message'
    },
);
```

A rule may also return a string, which becomes the error message (handy when it depends on the value). `$input` is everything that was posted, for rules that compare fields. The key (`starts_with`) is saved in the module, so do not rename it once a module uses it; if you remove a rule from the file, modules that used it simply skip it (and log an error). A rule's code lives in your repository, never in the database, so the Generator cannot be used to inject PHP.

Things to know:

- **Fields are append-only.** On an existing module you can relabel fields, change options and settings, and add fields (a column is added). Names and types of existing fields are locked, and a field cannot be removed; to start over, delete the module (you must type its key; this **drops the table with all its records**, deletes its uploaded files and its permissions).
- **Uploads** go to `uploads/crud/<key>/` under random names. The server checks size, extension (scripts, HTML and SVG are never accepted) and, for images, the real content; images are re-encoded, which also strips metadata. `uploads/.htaccess` stops anything there from executing on Apache. **On nginx add the equivalent** (e.g. `location ^~ /uploads/ { location ~ \.php$ { return 403; } }`). Mind PHP's `upload_max_filesize` / `post_max_size`, which cap what a form can send whatever limit you set here.
- Choices read from another table load up to 500 rows into the dropdown.
- Everything is validated on the server (`App\Crud\Definition`, `RecordValidator`, `Uploader`); the browser only helps.

## Login security & audit log

Run `php index.php console migrate` (the installer does it for you) to create the `login_locks` and `audit_logs` tables. Both features switch themselves off quietly while the tables are missing.

### Login blocking

- **5 wrong passwords** block the IP address *and* the account for **1 hour** — even the right password is refused during the block.
- Getting blocked **3 times in a row** blocks it for **1 day**. A good sign-in resets the account's counters; the "in a row" streak is forgotten after 7 days without a block.
- Unknown e-mail addresses are never stored, so attackers can't fill the table, and the messages never say whether an e-mail exists.
- The numbers are editable under **Settings → Security** (`lock_max_attempts`, `lock_minutes`, `lock_strikes`, `lock_long_hours`).
- Admins with the `security.unblock` permission lift a block at **Admin → Login security**, per IP or per account. Locked out completely? `php index.php console unblock 203.0.113.5`, `... unblock admin@example.com` or `... unblock all`.

### Audit log

**Admin → Audit log** (permission `audit.view`, read-only) lists who did what, when and from which IP, with filters for action, entity and dates; *Details* shows the content: everything on an add, before → after on an edit, everything that was removed on a delete. Passwords, tokens, secrets and API keys are shown as `[hidden]`.

Already logged: users (role changes, sign-up), roles, settings, generator modules, every record of a generated CRUD module, sign-in/sign-out, blocks and unblocks, and the installation. Log your own actions from any controller (the `Audit` library is autoloaded):

```php
$this->audit->created('posts', $id, $title, $values);               // everything that was added
$this->audit->updated('posts', $id, $title, $before, $after);       // only the differences; nothing is written if there are none
$this->audit->deleted('posts', $id, $title, $row);                  // what was removed
$this->audit->event('export', 'posts', null, 'Monthly report');     // anything else
```

Values are shortened (500 characters each, ~60 KB per entry) and keys that look like secrets are hidden; pass extra column names as the last argument to hide more. The table grows forever — delete old rows with your own scheduled query if you need a retention period.

## Exports

When you create a module in the generator you can tick **CSV**, **Excel** and **PDF** under "Download the list as". Nothing is on by default. The list page then gets an **Export** button that downloads what the search box currently matches (oldest first), for users whose role has the module's `export` permission (`super_admin` always; give other roles the permission on the Roles page — the `admin` role gets it for new modules).

What is exported: the columns of the module without password fields, with dropdown values shown as their labels, uploads as file names, numbers as real numbers in Excel and `Created` at the end. Every export is written to the audit log (format, rows, search).

Built so a big table does not hurt the server:

| | How | Default row limit (`.env`) |
|---|---|---|
| CSV | streamed while the table is read | 1,000,000 (`EXPORT_MAX_ROWS_CSV`) |
| Excel | written straight to a temporary file (flat memory: 60,000 more rows cost under 1 MB), then sent | 250,000 (`EXPORT_MAX_ROWS_XLSX`; Excel itself stops at 1,048,575) |
| PDF | the page layout is built in memory, so keep it for small lists | 2,000 (`EXPORT_MAX_ROWS_PDF`) |

- The table is read in chunks of 1,000 rows by `id` (keyset paging, not `OFFSET`), so the cost per chunk does not grow with the position.
- A search that matches more than the limit is refused **before** anything is sent, with a hint to narrow it down or use CSV.
- One export at a time per person (a lock in the shared cache, see below); `EXPORT_TIME_LIMIT` seconds (default 300) per request.
- Cells that start with `=`, `+`, `-` or `@` get a leading quote in CSV, and Excel text is stored as text, so a value like `=HYPERLINK(...)` can never run in a spreadsheet.
- Measured on the test setup (SQLite, PHP 8.3, 403,000 rows): CSV of everything in 3 s, Excel of 111,000 rows in 4.6 s with about 2 MB of memory.
- PDF uses [dompdf](https://github.com/dompdf/dompdf) (remote files and PHP in the HTML are switched off); Excel is built by `App\Export\XlsxWriter`, a small streaming writer, because libraries that hold the whole workbook in memory need hundreds of MB for this size.
- Behind a reverse proxy with a short timeout (nginx's `proxy_read_timeout` is 60 s by default) raise it, or keep `EXPORT_MAX_ROWS_XLSX` low: Excel files are sent only once finished.

Not included: exporting in the background and e-mailing the file. Past a million rows, do that with a queue worker.

## Big data & several servers

The starter is meant to grow into a large application, so these are built in rather than left as advice. Everything is configured from `.env` (see `.env.example`); with no settings it runs as before on one server.

**Lists (DataTables)**
- Search, sort and paging happen in SQL; the page size is capped at 100.
- Counting is capped: past `DATATABLE_COUNT_CAP` rows (default 100,000) the table says "1–10 of 100,000+" and paging stops there, so a page turn never scans millions of rows or runs an `OFFSET` of millions (a crafted `start=900000000` is clamped). Search narrows it down.
- Generated tables only have a primary key. For a table that will hold millions of rows add indexes for the columns you sort by or filter on (`ALTER TABLE ... ADD INDEX`) — sorting an unindexed text column of 400,000 rows takes about a second on SQLite, more on a busy server. The search box uses `LIKE '%word%'`, which no index can serve; for very large tables replace it with a prefix search or a search engine.

**Several app servers behind a load balancer**

| Setting (`.env`) | What it does |
|---|---|
| `TRUSTED_PROXIES` | Addresses/subnets of your load balancer or CDN. **Set this**, otherwise every visitor looks like the balancer and one person's wrong passwords block everybody (login blocking is per IP). The real address is then read from `X-Forwarded-For`. |
| `SESS_DRIVER` | `files` (default; needs sticky sessions with more than one server), `database` (table `ci_sessions`, created by the migrations) or `redis`. `SESS_SAVE_PATH` overrides the location. |
| `CACHE_DRIVER` | `file` (default), `redis` or `memcached`. Used by the rate limiter and the export lock; falls back to files if the backend is unreachable. |
| `REDIS_HOST`, `REDIS_PORT`, `REDIS_PASSWORD` | For the two settings above (`docker compose --profile ha up` starts a Redis). |
| `LOG_CHANNEL=stderr` | Write logs to standard error so the platform (Docker, Kubernetes, systemd) collects them in one place. `LOG_THRESHOLD` sets the level. |

- **Uploads** go to `uploads/`. Mount shared storage (NFS, EFS, ...) there on every server — local disks would give each server its own files. There is no S3 driver.
- **Health checks:** `GET /health` (alive) and `GET /health/ready` (a real query runs, the shared cache answers, `application/cache` and `application/logs` are writable) answer `200`/`503` with only ok/failed per check. Point the balancer's check at `/health/ready`.
- **Deploys:** `php index.php console migrate` takes a MySQL advisory lock, so several servers migrating at once is safe.
- **Housekeeping:** `audit_logs` only grows. Set *Settings → Security → Keep the audit log for (days)* and run `php index.php console prune` nightly from cron; it also drops idle login-lock rows. Deleting is done 2,000 rows at a time so the tables are never locked for long.
- **Stateless app servers:** nothing else is kept on the server's disk besides the above (settings, roles, menus and modules live in the database).

### A separate database server for writing

If your MySQL has a primary and a replica, let the application read from the replica and write to the primary. `DB_HOST` is where it reads; add the server for writing to `.env`:

```ini
DB_HOST=10.0.0.12          # replica: reading
DB_WRITE_HOST=10.0.0.11    # primary: insert, update, delete, CREATE/ALTER TABLE, transactions
DB_WRITE_PORT=3306
# DB_WRITE_USERNAME= / DB_WRITE_PASSWORD=   only if they differ from DB_USERNAME / DB_PASSWORD
```

A host or a port alone is enough. With both empty nothing changes: one connection does everything. No code has to change either; `$this->db` picks the server per query, raw `query()` calls included.

**`application/config/database.php` made before this feature** needs the `'write' => array(...)` block from `database.php.example` added to `$db['default']`; without it the `DB_WRITE_*` settings are ignored.

**The two servers must replicate.** The application does not copy data from one to the other; set that up in MySQL or at your hosting provider. Two unconnected servers would make everything you save seem to disappear.

A replica is always a little behind, so these read from the write server as well:
- everything after the first write in a request, transactions, and `SELECT ... FOR UPDATE`;
- every request that is not a page view (`POST`, `PATCH`, `DELETE`, ...) and the console, so checks before saving see the latest data;
- the browser or API key that just wrote, for `DB_WRITE_STICKY_SECONDS` (default 10; `0` switches this off). Raise it if your replica is often further behind. Other visitors see the change when the replica has it;
- sign-in, roles and permissions, API keys, e-mailed links and database sessions. A signed-in page view therefore needs both servers.

In your own code, `$this->db->writer()->get('stock')` reads one thing from the write server, and `$this->db->use_writer()` moves the rest of the request there. Use it before a `SELECT` that calls a stored function which writes: the application cannot see that from the query. `GET /health/ready` checks both servers.

Not included (so you know): setting up the replication itself, spreading reads over several replicas, sharding, a job queue, S3 storage, and caching of settings/permissions (they are small queries on every request; role changes apply immediately because nothing is cached).

## REST API generator

Any module made with the [CRUD generator](#crud-generator) can also have a REST API, for a mobile app or another system. Nothing has an API until you ask for it:

1. **Admin → Generator**, open a module (or make one) and tick **REST API**: Read, Add, Edit, Delete.
2. **Admin → API → New key**: name the key, tick what it may do per module, and copy it. It is shown once; only its hash is stored.
3. Open **`/api/docs`**. The documentation is generated from the module's fields, with a curl example for each endpoint and a form to try it. Change the module and the documentation changes with it.

```bash
curl https://example.com/api/v1/products -H 'Authorization: Bearer ak_...'
```

| Request | Does | Needs |
|---|---|---|
| `GET /api/v1/{module}` | list: `page`, `per_page`, `q`, `sort=-price,name`, `filter[field]=value` | Read |
| `GET /api/v1/{module}/{id}` | one record | Read |
| `POST /api/v1/{module}` | add | Add |
| `PATCH /api/v1/{module}/{id}` | change the fields you send (`PUT` does the same) | Edit |
| `POST /api/v1/{module}/{id}` | the same as `multipart/form-data`, for files | Edit |
| `DELETE /api/v1/{module}/{id}` | delete | Delete |

- **Same rules as the admin.** Validation, uploads and the audit log are shared (`Crud_records`); the log names the key. Password fields can be written but are never returned. All other fields are readable, also those hidden from the admin list.
- **Two layers, like the CRUD permissions.** What the generator switches off is off for every key. Keys do not follow roles: a key reaches every record of the modules it is given, so only `super_admin` can make them.
- **Limits.** Each key has its own requests per minute (60 by default) and an optional last day. With several servers set `CACHE_DRIVER=redis` so they count together.
- **Documentation access.** Only super admins see `/api/docs` until you turn on Settings → REST API → *Public API documentation*. `/api/openapi` is the same as an OpenAPI 3.0 file, to import in Postman, Insomnia or a code generator.
- **Errors** are always JSON: `{"status", "error", "message"}`, plus `"errors"` per field.
- The key goes in `Authorization: Bearer` or `X-API-Key`, never in the address. There are no CORS headers, so web pages on another domain cannot call the API from the browser: a key in a public page would be readable by everyone. Call it from that site's server.

Existing installs: run `php index.php console migrate` once, for the `api_keys` table.

## Menu builder & page builder

Both are under the **Content** section of the admin sidebar and need `php index.php console migrate`. The `admin` role receives their permissions (except `pages.html`, below); `super_admin` has everything.

**Menu builder** (`admin/menus`, permissions `menus.*`). Builds the admin sidebar without editing `application/config/menu.php`, stored in the database so changes show up at once. Three kinds of entry: a **link**, a **dropdown** (no address of its own; it opens the links put inside it, and an empty one is not shown) and a **section** heading. Entries nest up to three levels, are ordered by dragging or with the arrow buttons, and can each be limited to a permission or to super admins (items inside a dropdown follow their own permission). The items from `menu.php` always stay; the built ones are added after them.
- **Icon picker.** The icon field has a *Choose* button that opens a searchable grid of all ~2,050 Bootstrap Icons (full screen on phones); typing a class by hand still works. The same picker is on the module generator's menu-icon field. To use it on your own form: `<input type="text" name="icon" data-icon-picker="<?= asset_url('vendor/bootstrap-icons/icons.json') ?>">` and load `assets/js/icon-picker.js`. (`icons.json` is generated from the vendored CSS; regenerate it when you update the icon font.)
- A link is a page of this site (`dashboard`, `page/about`) or an `http(s)://`, `mailto:` or `tel:` address. Anything else (`javascript:`, `data:`, `//host`, addresses with spaces) is refused, and it is checked again when the sidebar is drawn.
- A parent must exist, be a link or a dropdown, and not be the item itself or one of its own descendants; a section is always top level and cannot hold items.

**Page builder** (`admin/pages`, permissions `pages.*`). Builds public pages from blocks (hero, text, features, call to action, image, custom HTML), served at `/page/{address}`. The list is a server-side DataTable. A draft is a 404 for the public and a preview (not cacheable) for editors.
- Text is escaped. The **Text block** may contain basic formatting; it is rebuilt from an allow-list (`App\Page\Html`): only `p br strong em b i u ul ol li h2 h3 h4 blockquote code pre span hr a`, no attributes except a safe `href` on links (which get `rel="noopener noreferrer"`), scripts and styles removed.
- Link and image addresses go through `App\Page\Links`: `javascript:`, `data:` and similar never become a link; pages of this site are turned into full addresses, so `register` works from `/page/about`.
- The **Custom HTML** block is raw on purpose and can run scripts for every visitor, so adding or changing one needs the separate permission **`pages.html`**. It is not in the `admin` role (not even on a fresh install); an editor without it can keep the HTML blocks a page already has, unchanged, but not add or edit one. Give it only to people you trust as much as a developer.
- Colours are optional `#hex` values; empty uses the theme colour.

## One-click installer

On a fresh checkout the home page shows a **Finish setting up** card with an **Install now** button (it leads to `/install`). The form asks for the application name and your administrator account (and, only when there is no working connection, the database server, user, password and name) and then, in one go:

1. checks the server (PHP version, extensions, writable folders);
2. creates the database if it is missing (needs a MySQL / MariaDB user that may create databases; `root` in Laragon can);
3. saves the connection in `application/config/database.php` if there was no file or the connection did not work (the old file is kept as `database.php.bak`);
4. runs every migration;
5. saves the application name and creates your account as a **super admin** (the developer role), then signs you in and opens the dashboard.

**It locks itself.** As soon as the application has a user, `/install` redirects away and the card disappears, so it cannot be used to reset or take over a running site. It also only works in the `development` / `testing` environments; on a server running `CI_ENV=production` it is a 404 unless you put `INSTALLER_ENABLED=true` in `.env` for the first install (remove it afterwards). If you prefer the command line, `php index.php console migrate` and `console seed` still do the same job.

If the installer cannot write `application/config/database.php` (folder not writable) it shows the file's content so you can save it yourself.

## Cloudflare Turnstile

A privacy-friendly CAPTCHA for the login and register forms. It is **off by default**; nothing changes until you turn it on.

1. In the Cloudflare dashboard, create a Turnstile site and copy its **site key** and **secret key**.
2. Log in as an admin → **Settings → Security**, switch Turnstile on, paste both keys, and choose which forms use it (login, register, forgot password), plus the widget theme and size. Saving with Turnstile on but a key missing is rejected.

The keys can also come from the environment (`TURNSTILE_SITE_KEY`, `TURNSTILE_SECRET_KEY` in `.env`) as defaults; a value saved in Settings wins. The secret is never printed back into the page.

**Locally**, Cloudflare publishes dummy keys that need no real site (see "Testing" in their Turnstile docs): site key `1x00000000000000000000AA` with secret `1x0000000000000000000000000000000AA` always passes; `2x00000000000000000000AB` / `2x0000000000000000000000000000000AA` always fails.

**Protect another form** with two lines:

```php
// the form's view, above the submit button
<?php echo turnstile_widget('contact') ?>

// the controller, after the form's own validation
if (!$this->turnstile->verify_for('contact')) {
    $error = $this->turnstile->error_message();   // safe to show the visitor
}
```

Add a `turnstile_on_contact` switch to `application/config/app_settings.php` (copy `turnstile_on_login`) so the form can be toggled in Settings.

Notes:
- If Cloudflare can't be reached (or the secret is wrong) the form is **rejected**, not skipped, so an outage can't be used to bypass the check; the cause is logged.
- While Turnstile is on, the `Content-Security-Policy` header also allows `https://challenges.cloudflare.com` (script, frame, connect) — see `application/hooks/SecurityHeaders.php`.
- `TURNSTILE_VERIFY_URL` overrides the verification endpoint (for tests with a fake server, or an outbound proxy).

## Error handling

Stock CI3 shows uncaught exceptions as a small inline box in development and a **blank page** in production. This starter replaces that with CI4/Laravel-style error handling (`application/core/MY_Exceptions.php`):

| | Development (`display_errors` on) | Production / testing |
|---|---|---|
| Uncaught exception or fatal error | Full debug page: exception + "caused by" chain, stack trace with code snippets, request/headers/session, app info, recent DB queries | `500 \| Server Error` page |
| `abort()`, `show_404()`, `show_error()`, CSRF failure | Error page for that status code | Error page for that status code |
| AJAX / `Accept: application/json` request | JSON error (with exception, file, line, trace) | JSON error (`status`, `error`, `message`) |

**Stop a request with an HTTP error** from anywhere — controller, model, library:

```php
abort(404);                                   // 404 page
abort(403, 'You cannot edit this post.');     // message is shown to the user
abort_if(! $post, 404, 'Post not found.');
abort_unless(has_role('admin'), 403);
abort(503, '', ['Retry-After' => '120']);     // extra response headers

throw \App\Exceptions\PageNotFoundException::forPageNotFound(); // CI4 style
throw new \App\Exceptions\HttpException(409, 'Already exists.');
```

HTTP exceptions below 500 are not written to the error log; everything else is logged with its stack trace (subject to `log_threshold`).

**Customize the pages** in `application/views/errors/html/`, the same way as Laravel's `resources/views/errors/`: the handler uses `{status}.php` (e.g. `404.php`), then `4xx.php`/`5xx.php`, then `minimal.php`. Add `402.php`, `4xx.php`, etc. and they're picked up automatically. Each view gets `$status_code`, `$status_text`, and `$message`. The development page is `debug.php`.

**Settings** live in `application/config/errors.php`: force debug mode on/off (default: follows `display_errors`), the editor that file links open in (`vscode`, `phpstorm`, `sublime`, … — or `ERROR_EDITOR` in `.env`), exception classes not to log, and which request/session keys are masked on the debug page. Never enable debug mode in production.

To go back to CI3's stock error handling, remove the `require_once APPPATH.'core/error_handlers.php';` line from `index.php` and delete `application/core/MY_Exceptions.php`.

## CLI console (migrations & seeders)

CodeIgniter 3 has no built-in artisan-like CLI. `application/controllers/Console.php` is the idiomatic CI3 way to get one — a normal controller invoked from the command line instead of over HTTP, refusing to run any other way:

```bash
php index.php console migrate          # run pending migrations (takes a database lock, so several servers can deploy at once)
php index.php console seed             # run every application/seeds/*_seeder.php
php index.php console seed users       # run one seeder by name
php index.php console unblock <ip|email|all>   # lift a login block (see Login security)
php index.php console prune            # delete old audit rows / idle locks / old e-mail tokens (run it nightly from cron)
php index.php console mailtest you@example.com   # send a test e-mail with the .env mail settings
```

Add a migration with CI3's normal `CI_Migration` API in `application/migrations/`. Add a seeder by creating `application/seeds/<name>_seeder.php` with a class extending `CI_Seeder` and implementing `run()` — see `application/seeds/users_seeder.php`.

## DevelBar

- Enabled by default whenever `ENVIRONMENT === 'development'` (that's the default — see `index.php` — unless a `CI_ENV` variable says otherwise). Toggle it in `application/third_party/DevelBar/config/develbar.php` (`$config['enable_develbar']`).
- You can extend the gate to also show DevelBar for your seeded admin account in production — see the comment in that config file for exactly how, using `has_role('admin')` from the auth helper (or your own check) rather than a guess.
- Sections available: Benchmarks, Memory Usage (with a per-view breakdown), Request, Database, Hooks, Models, Libraries, Helpers, Views, Config, Session, and Ajax (live request inspection).

## Code quality tooling

All wired as Composer scripts and run in CI:

```bash
composer analyze     # PHPStan (level 3), scoped to application/ code this project owns
composer cs-check     # PHP-CS-Fixer, dry run
composer cs-fix        # PHP-CS-Fixer, applies fixes
composer test            # PHPUnit — tests-app/, not CI3's own tests/
composer serve             # php -S localhost:8000
```

Scope is deliberate: `system/`, `application/third_party/`, and CI3's own `tests/` are vendored/framework code this project doesn't own — linting or type-checking it would just be noise and make it harder to diff against upstream if it's ever re-vendored. See `phpstan.neon.dist` and `.php-cs-fixer.dist.php` for the exact paths.

CodeIgniter 3's dynamic "super object" pattern means PHPStan needs a bit of help knowing what `$this->load`, `$this->db`, etc. actually are — see the `@property` docblocks on `CI_Controller`, `CI_Model`, `MX_Controller`, and individual controllers/models for how that's handled. Follow the same pattern in your own code and PHPStan stays useful instead of noisy.

## Docker

```bash
docker compose up --build
```

Starts the app on http://localhost:8080, MySQL on `3306`, and phpMyAdmin on http://localhost:8081 (add `--profile ha` to also start Redis, then set `SESS_DRIVER=redis`, `CACHE_DRIVER=redis` and `REDIS_HOST=redis`) (user `root`, password `secret` — this is a local dev default, change it for anything beyond your own machine). The container copies `database.php.example` to `database.php` automatically and reads connection details from `docker-compose.yml`'s `environment:` block via the same `getenv()` fallback pattern `.env` uses locally — no extra config needed to get a working database inside the container.

Run migrations/seeders inside the running container:
```bash
docker compose exec app php index.php console migrate
docker compose exec app php index.php console seed
```

> **Note:** the Docker setup follows the same patterns verified elsewhere in this README (env-var-driven config, the migrate/seed CLI, the smoke-tested routes) but wasn't run end-to-end in a container during development of this starter — there was no Docker runtime available in that environment. Sanity-check it (`docker compose up --build`, then hit `/health`) before relying on it for anything real, and please open an issue if something doesn't match.

## Troubleshooting

**"No input file specified." (Laragon, XAMPP, shared hosting) or every page except `/` is a 404.**
This is the classic CodeIgniter-on-CGI/FastCGI problem. The old rewrite rule sent requests to `index.php/login`; when PHP runs as CGI/FastCGI, Apache then hands PHP a script path that does not exist and PHP answers "No input file specified." The root `.htaccess` now rewrites to `index.php?/login`, which works with every PHP setup, so **update `.htaccess`** and reload Apache. If it still happens:
- Make sure the virtual host's document root is the project folder (the one containing `index.php`), and that the folder allows overrides (`AllowOverride All`, which is Laragon's default) and `mod_rewrite` is on.
- Living in a sub-folder (`http://localhost/my-project/`)? Uncomment `RewriteBase /my-project/` in `.htaccess`.
- On **nginx** (Laragon can use it) `.htaccess` is ignored. Use:
  ```nginx
  location / { try_files $uri $uri/ /index.php?$query_string; }
  location ~ \.php$ {
      include fastcgi_params;
      fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;   # a wrong path here is the other cause of "No input file specified"
      fastcgi_pass 127.0.0.1:9000;
  }
  location ~ /\.(?!well-known) { deny all; }
  location ~ ^/(application|system|vendor|tests-app|\.git)/ { deny all; }
  ```
  (`uploads/` should also refuse `.php`, see the note under the CRUD generator.)

**Is my `.env` safe?**
The root `.htaccess` now refuses requests for `.env`, `composer.json`/`composer.lock`, the `application/`, `system/`, `vendor/` and `tests-app/` folders and a few other files, instead of serving them as plain downloads. On nginx add the `deny` rules above; and ideally keep secrets out of the web root altogether in production.

**I see a blank page or a 500 error.**
Turn on PHP error display and check your PHP version (`php -v`) — this starter needs 8.3+. If you're on shared hosting, check its error log; `display_errors` is often off by default there.

**"Deprecated: Creation of dynamic property" warnings are back.**
This usually means `system/` got replaced with a fresh, unpatched CodeIgniter 3 download. See [PHP 8.2+ compatibility notes](#php-82-compatibility-notes) below.

**"Class not found" / autoload errors right after cloning.**
The `vendor/` folder is missing. Run `composer install`, or install from the [release ZIP](#quick-start), which already contains it.

**Database connection errors on a page that doesn't even use the database.**
Make sure `application/config/database.php` exists (step 2 of [Quick start](#quick-start)) — CodeIgniter fatals if a controller loads the `database` library and the config file is missing. Auth (`/login`, `/register`) and `/health` both load it.

**DevelBar isn't showing up.**
Check `ENVIRONMENT` — it only shows in `development` by default.

**Login says "Too many failed login attempts."**
That's [login blocking](#login-security--audit-log): 5 wrong passwords block the IP address and the account for an hour. An admin lifts it at Admin → Login security, or run `php index.php console unblock <ip|email|all>`. Behind a load balancer or CDN, set `TRUSTED_PROXIES` in `.env`, otherwise every visitor shares the balancer's address and one person's mistakes block everybody.

**The Export menu has no Excel option / "not installed".**
Excel needs PHP's `zip` extension and PDF needs `dompdf` (in the release ZIP; otherwise `composer install`). The generator shows the format greyed out when it is missing.

**Verification, reset or Google sign-in does nothing.**
Run `php index.php console migrate` first, then check the mail settings with `php index.php console mailtest you@example.com`. For Google, the redirect URI registered in the Google Cloud console must be exactly `https://your-site/google/callback`.

**A page I made is a 404 / the menu builder shows no tables.**
The menu and page tables come from migrations: `php index.php console migrate`. Drafts are only visible to people who may edit pages.

**I want clean URLs without `index.php` in them.**
Already set up — a root `.htaccess` handles the rewrite, and `application/config/config.php` already has `index_page` set accordingly. If your server doesn't have `mod_rewrite`, set `$config['index_page'] = 'index.php'` there instead (see the comment in `.htaccess`).

## PHP 8.2+ compatibility notes

If you ever re-vendor a fresh copy of CodeIgniter 3's `system/` directory (upgrading to a newer point release, for instance), you'll need to reapply `#[\AllowDynamicProperties]` in three places — patches on top of upstream CI3, not part of it:

- All 15 classes in `system/core/*.php`: `URI`, `Router`, `Controller`, `Loader`, `Model`, `Input`, `Config`, `Exceptions`, `Hooks`, `Log`, `Utf8`, `Lang`, `Benchmark`, `Security`, `Output`
- `system/database/DB_driver.php`'s `CI_DB_driver` (covers every DB driver through inheritance) — only throws once something actually connects to the database, so it's easy to miss on a quick check
- `system/libraries/Driver.php`'s `CI_Driver_Library` (covers `CI_Cache` and any other driver-composite library) — only throws once a driver (e.g. the file cache used by `Ratelimiter`) actually loads

## Contributing

Bug reports, fixes, and improvements are welcome. See [CONTRIBUTING.md](CONTRIBUTING.md) for dev setup, how to add a module, code style, and what to run before opening a PR.

## License & credits

CodeIgniter 3 itself is MIT-licensed (see [`license.txt`](license.txt)). The vendored libraries carry their own licenses — check their directories under `application/third_party/` before assuming terms:

- [HMVC / Modular Extensions](https://github.com/5112n4/wiredesignz-codeigniter-modular-extensions) — originally by wiredesignz
- [DevelBar](https://github.com/JCSama/CodeIgniter-develbar) — by JCSama
