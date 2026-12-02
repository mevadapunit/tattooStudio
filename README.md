# TattooMe: tattoo artist & studio platform (Laravel 10 + Vue 3)

TattooMe connects tattoo clients with licensed artists and runs the artist's studio: quotes,
bookings with deposits, consent forms, payments and expenses, subscriptions, a public artist
directory and the marketing website. A single Laravel application serves a **Vue 3 single-page
app** for five kinds of users, plus a JSON API for the existing mobile app.

<p align="center">
  <img src="docs/screenshots/site-home.png" width="49%" alt="Public website home page">
  <img src="docs/screenshots/admin-dashboard.png" width="49%" alt="Admin dashboard">
</p>
<p align="center">
  <img src="docs/screenshots/admin-site-pages.png" width="49%" alt="Admin › Site pages (website CMS)">
  <img src="docs/screenshots/account-quote-request.png" width="49%" alt="Customer quote request">
</p>

---

## Contents

1. [What it does](#1-what-it-does)
2. [Tech stack](#2-tech-stack)
3. [Architecture](#3-architecture)
4. [Code design and standards](#4-code-design-and-standards)
5. [Run it locally (step by step)](#5-run-it-locally-step-by-step)
6. [Demo accounts](#6-demo-accounts)
7. [Tests and code style](#7-tests-and-code-style)
8. [Global search (Meilisearch)](#8-global-search-meilisearch)
9. [Security](#9-security)
10. [Email, scheduled jobs and webhooks](#10-email-scheduled-jobs-and-webhooks)
11. [Deployment checklist](#11-deployment-checklist)
12. [Project history: Blade to Vue](#12-project-history-blade-to-vue)
13. [Guided tour for reviewers](#13-guided-tour-for-reviewers)
14. [Known limitations](#14-known-limitations)

---

## 1. What it does

| Role | Signs in at | Main features |
|---|---|---|
| **Admin** | `/login?role=admin` | Dashboard with KPIs and calendar; artists (create, edit, hold, sign in as), artist requests and report (Excel/PDF); customers, walk-ins, sales team, referrals; all appointments, quotes and reviews; payments, expenses, 1099 report; subscriptions, plans & features, billing logs; **Site pages** CMS for the public website; contact and advertise inboxes; settings. |
| **Artist** | `/login?role=artist` | Own dashboard and calendar; quotes (price proposals, discounts), appointments (state machine, deposits, reschedule, "tattoo done"), walk-ins with digital consent forms; payments, expenses, 1099; artworks, banners, carousel, social posting; travel dates; profile, hours and shop; subscription (Stripe ACH); tutorials. |
| **Studio Admin** (front desk) | `/login?role=studio` | A restricted artist session for the receptionist: dashboard, appointments, calendar and walk-ins only. Everything else is denied on the server, not just hidden. |
| **Sales** | `/login?role=sales` | The artist screens, scoped to the artists that sales person signed up. |
| **Customer** | `/login?role=customer` | Artist directory with location, style and image search; quote requests with an interactive **body map**; booking from the artist's real availability; deposits, reschedule, cancel, confirm; invoices (PDF); profile. |
| **Public** | `/` | The marketing website (formerly WordPress), now served from the database and edited in Admin › Site pages. Artist profiles (`/a/:username`), artist locator map, travelling artists, conventions, contact, advertise and convention forms, AI tattoo analyzer, and signed email-link pages (consent form, review, referral, retry payment). |

## 2. Tech stack

| Layer | Technology |
|---|---|
| Backend | PHP 8.2, **Laravel 10**, MySQL 8 |
| Frontend | **Vue 3** (`<script setup>`), vue-router 4, **Tailwind CSS 4**, reka-ui (headless, accessible primitives), lucide icons, Vite 6 |
| Search | **Laravel Scout + Meilisearch**, with an automatic database fallback |
| Payments | Stripe (ACH via Financial Connections), webhooks |
| Documents | dompdf (invoices, agreements, consent PDFs), maatwebsite/excel (exports) |
| Tooling | PHPUnit feature tests, Laravel Pint (PSR-12), GitHub Actions, Docker Compose for local services |

## 3. Architecture

```
Browser ──► Vue 3 SPA (resources/spa) ──fetch──► /spa-api/*   (Laravel, "web" middleware:
   ▲          vue-router, kit components                         session cookie + XSRF token)
   │                                                                  │
   │                                     ┌────────────────────────────┴──────────────────────────┐
   │                                     │ Controllers (thin)  app/Http/Controllers/Spa/<Area>    │
   │                                     │   FormRequest ─► Policy ─► Action / Service ─► Resource │
   │                                     │ Domain layer        app/Domain/<Area>                  │
   │                                     │   Actions · Services · DTOs · Enums · Queries · Mail   │
   │                                     └───────┬────────────────────┬──────────────────────────┘
   │                                             ▼                    ▼
   └──── first page load ◄── resources/views/spa.blade.php     MySQL        Meilisearch (Scout)
          (one HTML shell + server-side <title>/og tags)

Mobile app ──► /api/*  (routes/api.php, Sanctum tokens, unchanged)
Stripe     ──► /stripe/webhook        Hosting cron ──► /cron_* URLs + `php artisan schedule:run`
Old links  ──► routes/legacy.php: every old Blade URL keeps its name and redirects to its Vue page
```

**Key decisions**

- **SPA on the same origin, session auth.** The SPA talks to `/spa-api` with Laravel's own session
  and XSRF cookie, so there are no tokens in `localStorage` and the same guards (`admins`,
  `artists`, `sales`, `customers`) serve both the SPA and the old URLs. `/api` stays for the mobile app.
- **One error shape.** Every API error is `{ "error": { "code", "message", "meta" } }`. Validation
  errors (422) are mapped onto form fields automatically by `resources/spa/composables/useForm.js`.
- **Modules own their files.** Each area registers its own routes (`routes/spa/<area>.php`), menu
  entries, router module (`resources/spa/router/modules/<area>.js`) and service provider, so areas
  can be built and reviewed independently. `routes/spa.php` and `router/index.js` load them by glob.
- **Shop wall clock.** The business runs on `America/Los_Angeles` time. Dates are sent without an
  offset (`Y-m-d\TH:i:s`) and shown as-is, so a 2 pm appointment is 2 pm for everyone.
- **Old URLs never break.** `routes/legacy.php` was generated from the removed Blade routes: each
  old URL keeps its route name (so `route('…')` in emails and commands still works) and redirects
  to the matching Vue page, following the signed-in role.

### Project structure

```
app/
  Domain/<Area>/            business logic: Actions, Services, DTOs, Enums, Queries, Mail
     Auth  Billing  Bookings  Customer  Dashboard  Money  Notifications  People
     PublicSite  Search  Site  Spa
  Http/Controllers/Spa/     thin JSON controllers per area (+ LegacyRedirectController)
  Http/Requests/Spa/        FormRequests (validation + authorisation)
  Http/Resources/Spa/       JsonResources (response shape, camelCase)
  Policies/                 one policy per exposed model (artist scoping lives here)
  Providers/Spa/            per-area providers: bindings, policies, listeners
  Spa/                      SPA session payload (SpaSession) and menu (SpaNav)
  Http/Controllers/{Api,…}  mobile API and the few older classes still used by it, crons and emails
resources/spa/
  main.js  App.vue  router/  layouts/  styles/
  components/ui  components/data      shared kit (Button, DataTable, Sheet, DatePicker, OtpInput, …)
  components/shell                    sidebar, header search (⌘K), notifications, impersonation banner
  pages/<area>  components/<area>  lib/<area>
routes/
  spa.php + spa/<area>.php   JSON API for the SPA        api.php     mobile API
  system.php                 Stripe webhook + cron URLs  legacy.php  old URLs → Vue pages
database/
  schema/mysql-schema.sql    full schema (loaded first by `migrate`)
  migrations/                changes on top of the schema
  seeders/                   ReferenceDataSeeder, SitePagesSeeder, DemoSeeder
tests/Feature/Spa/<Area>/    feature tests per area
```

## 4. Code design and standards

The new code follows one pattern everywhere. Reading one area teaches you all of them.

**A request, end to end.** Here is an artist marking a tattoo session as done:

1. `routes/spa/appointments.php` maps `POST /spa-api/appointments/{id}/done` to a controller
   method, behind the `spa.auth` middleware (role check, plus the opt-in front-desk flag `desk`).
2. A **FormRequest** validates the body; its `authorize()` asks the **Policy**.
3. The **controller** stays thin: it resolves the model through the artist scope, calls one
   **Action** (`app/Domain/Bookings/Actions/…`), and returns a **JsonResource**.
4. The action holds the business rules (cannot complete a cancelled appointment, or one whose
   deposit isn't verified, or before it starts) and the side effects (the review email, sent once).
   It throws a domain exception that renders in the shared error shape.
5. The Vue page calls `api.post()`, shows a loading state, and toasts the result. A 422 lights up
   the right form fields.

**Conventions**

- **SOLID, small classes.** Services and actions are `final`, built by constructor injection and
  resolved from the container; there are no static helpers that hold state.
- **Type safety.** Every new PHP file declares `strict_types`. Properties, parameters and return
  types are all typed. Backed **enums** replace magic strings and legacy status numbers (e.g.
  `QuoteStatus` maps the legacy column values). Readonly **DTOs** carry data between layers.
- **Authorisation in one place.** Policies and query scopes decide who may act:
  - an artist sees only their own rows;
  - sales sees the artists they created;
  - admin sees everything.

  A row outside your scope answers **404, not 403**, so the API doesn't reveal that it exists.
  The front desk is **default-deny**: an endpoint must opt in.
- **Validation.** Every write goes through a FormRequest. Messages are full sentences, written for users.
- **Formatting.** Laravel Pint (PSR-12). CI fails on style drift in the new code.
- **No secrets in code.** Every key comes from `config/services.php`, which reads `.env`.
  `.env.example` documents every setting with an empty value.

## 5. Run it locally (step by step)

**Prerequisites:** PHP 8.2+ with `pdo_mysql`, `gd`, `intl`, `zip`, `bcmath`; Composer 2; Node 20+;
Docker (for MySQL, Meilisearch and Mailpit).

```bash
# 1. Get the code and dependencies
git clone <your-repo-url> tattoome && cd tattoome
composer install
npm install

# 2. Configure
cp .env.example .env
php artisan key:generate

# 3. Start MySQL 8 (port 3317), Meilisearch (7700) and Mailpit (1025 / UI 8025)
docker compose up -d

# 4. Create the schema and load data
php artisan migrate          # loads database/schema/mysql-schema.sql, then newer migrations
php artisan db:seed          # lookup data, the 181 website pages, demo accounts
php artisan storage:link
php artisan spa:search-reindex   # builds the Meilisearch indexes

# 5. Run it
npm run build                # or `npm run dev` for hot reload while editing Vue
php artisan serve            # http://127.0.0.1:8000
```

Then open **http://127.0.0.1:8000** (the public site) or **http://127.0.0.1:8000/sign-in**.

- **No Docker?** Point `DB_*` at any MySQL 8 database and set `SCOUT_DRIVER=database`. Search then
  runs SQL queries instead of Meilisearch.
- **Email:** in local development (`MAIL_MAILER=log`), every email is written to
  `storage/logs/laravel.log`, including two-step codes, password resets and booking emails.
  Set `MAIL_MAILER=smtp` to see them in Mailpit at http://127.0.0.1:8025 instead.
- **Website media:** the imported WordPress uploads (≈470 MB) are not in the repository. The
  pages work without them, but images show placeholders. Copy them into `public/spa/site/wp-content/`
  if you have them.

## 6. Demo accounts

`php artisan db:seed` creates one account per role. Every password is **`Demo1234!`**.

| Role | Email | Where |
|---|---|---|
| Admin | `admin@example.com` | `/login?role=admin` |
| Sales | `sales@example.com` | `/login?role=sales` |
| Artist (Premium plan) | `artist@example.com` | `/login?role=artist` |
| Studio Admin (front desk of the demo artist) | `studio@example.com` | `/login?role=studio` |
| Customer | `customer@example.com` | `/login?role=customer` |

You can sign in with an email or a username (e.g. `demo_artist`). Two-step login can be switched
on in each user's Settings page. To make it mandatory for some roles, set `SPA_REQUIRE_2FA_ROLES`
in `.env`.

## 7. Tests and code style

```bash
php artisan test        # feature tests (uses the separate tattoome_test database, see phpunit.xml)
vendor/bin/pint --test app/Domain app/Http/Controllers/Spa app/Http/Requests app/Http/Resources app/Policies tests
```

- `docker compose up` creates the `tattoome_test` database automatically. Tests never touch your dev data.
- The suite lives in `tests/Feature/Spa/<Area>`. It covers:
  - role access, including the front desk;
  - artist and sales scoping (another artist's row is a 404);
  - validation messages;
  - each area's main flow, e.g. register → verify email, two-step login, quote → booking →
    deposit → reschedule → cancel, consent and review links, sign in as + back, site page revisions.
- **CI** (`.github/workflows/ci.yml`) runs Pint, the tests against MySQL 8, and the Vue build on
  every push and pull request.

## 8. Global search (Meilisearch)

The header search box (⌘K / Ctrl+K) finds people, appointments by ID, quotes and invoices
(`#1234`) across the app.

- Models are indexed through **Laravel Scout** (`app/Models/Spa/Search/*`). The index settings
  (searchable, filterable and sortable fields) live in `config/scout.php`.
- `App\Domain\Search\GlobalSearch` runs one query per result group and **filters by role in the
  query itself**:
  - an artist only ever receives their own clients and appointments;
  - sales receives their artists' records;
  - the front desk gets walk-in links rather than customer pages.
- If Meilisearch is unreachable or `SCOUT_DRIVER` isn't `meilisearch`, the same service falls back
  to SQL. Numeric queries (IDs, phone numbers) always use SQL so exact matches aren't missed.
- Rebuild the indexes with `php artisan spa:search-reindex` (add `--fresh` to start from empty).

## 9. Security

- **Login:**
  - email or username;
  - a 15-minute lock after 5 failed attempts per account, plus a per-IP limit;
  - the same response time for unknown users.
- **Two-step login:** authenticator app (TOTP, secret encrypted at rest), emailed one-time codes or
  backup codes (stored hashed). "Remember this browser for 30 days" uses a trusted-device cookie.
- **Sessions:** every sign-in is recorded. Users can see their devices and sign any of them out
  remotely (Settings › Where you're signed in).
- **Signed links:** emailed links for consent forms, reviews and password invites are HMAC-signed
  or random tokens stored hashed, and they expire. The old guessable `/consent/{user}/{artist}/{id}`
  links now show an "expired" page.
- **Data access:** scoping and policies are enforced on the server for every role (see §4).
  Impersonation ("sign in as") is limited to admins (and sales, for their own artists) and is
  audited.
- **Input:** Site page HTML is sanitised on the server against an allow-list (DOMDocument, no
  `eval`-style shortcuts). Uploaded images are re-encoded, and amounts are always computed on the
  server, never taken from the client.
- **Abuse:** public forms use a honeypot, a math captcha checked on the server, per-email daily
  caps and named rate limiters.

## 10. Email, scheduled jobs and webhooks

- **Emails** are Laravel Mailables (`app/Mail`, `app/Domain/*/Mail`), sent synchronously
  (`QUEUE_CONNECTION=sync`).
- **Scheduler** (`app/Console/Kernel.php`; run `php artisan schedule:run` every minute):

  | Command | When |
  |---|---|
  | `appointments:send-reminders` | daily 05:30 |
  | `quotes:send-reminders` | daily 08:00 |
  | `appointment:send-informed-consent` | hourly, 2 h before a session |
  | `referrals:expire` | daily 00:00 |
  | `referrals:send-followups` | daily 09:00 |
  | `bbp:check-expirations` | daily 08:00 |
  | `travel:send-notifications` | daily 00:05 |
  | `subscriptions:process` | daily 09:00 |
  | `subscriptions:renew-ach` | daily 00:10 |
  | `app:subscription-cron-expense` | daily 00:10 |

  The same jobs can also be triggered by the IP-restricted `/cron_*` URLs in `routes/system.php`,
  for hosts without a scheduler.
- **Stripe webhook:** `POST /stripe/webhook`. Set `STRIPE_WEBHOOK_SECRET`.

## 11. Deployment checklist

1. `APP_ENV=production`, `APP_DEBUG=false`, real `APP_URL`, `php artisan key:generate` once.
2. Fill in the database, SMTP (`MAIL_*`), `ADMIN_EMAIL` (receives admin alerts), Stripe,
   `GOOGLE_MAPS_API_KEY` (restrict it to your domains), `OPENROUTER_API_KEY` and Meilisearch values.
   Set `SPA_REQUIRE_2FA_ROLES=ADMIN,SALES`, and `CRON_ALLOWED_IP` if your host calls the `/cron_*` URLs.
3. Deploy the code with these commands:
   ```bash
   composer install --no-dev -o
   npm ci && npm run build
   php artisan migrate --force
   php artisan db:seed --class=ReferenceDataSeeder --force
   php artisan config:cache route:cache view:cache
   php artisan storage:link
   php artisan spa:search-reindex
   ```
4. Add the cron entry for `php artisan schedule:run`, and point the Stripe webhook at `/stripe/webhook`.
5. **Never** run `DemoSeeder` in production. It refuses to run when `APP_ENV=production`.

## 12. Project history: Blade to Vue

The platform began as a Laravel app with server-rendered Blade + Bootstrap pages and a separate
WordPress marketing site. It was rebuilt as a single Laravel + Vue application, matching a
redesigned UI and feature set (light and dark themes, phone to desktop):

- every panel page moved to Vue, with business logic moved out of controllers into `app/Domain`;
- the WordPress site became database-backed **Site pages** with a block editor;
- old Blade URLs were kept alive as named redirects (`routes/legacy.php`), so emails already sent
  and bookmarks still work;
- security issues fixed along the way include:
  - IDORs on invoices, quotes and notifications;
  - client-supplied deposit amounts;
  - guessable consent links;
  - keys hard-coded in templates.

## 13. Guided tour for reviewers

Pressed for time? These files show how the project is put together:

| Look at | Why |
|---|---|
| `routes/spa.php`, `app/Http/Middleware/SpaAuthenticate.php` | How the SPA API is mounted, role checks and the default-deny front desk |
| `app/Domain/Customer/Actions/BookQuote.php`, `Services/SlotFinder.php` | A booking rule set: slots inside working hours, no overlaps, server-side prices |
| `app/Domain/Auth/Services/TwoFactorService.php`, `LoginAttemptLimiter.php` | Two-step login and lockout |
| `app/Domain/Search/GlobalSearch.php`, `config/scout.php` | Role-scoped search on Meilisearch with SQL fallback |
| `app/Domain/Site/Services/HtmlSanitizer.php` | Allow-list HTML sanitiser for the CMS |
| `app/Http/Controllers/LegacyRedirectController.php`, `routes/legacy.php` | Keeping hundreds of old URLs working after the rewrite |
| `resources/spa/router/index.js`, `layouts/PanelLayout.vue` | Route guards, role homes, the app shell |
| `resources/spa/components/data/DataTable.vue`, `composables/useList.js` | Lists with URL-synced filters, sorting, paging and phone layouts |
| `tests/Feature/Spa/Customer/CustomerPortalTest.php` | How flows and scoping are tested |

## 14. Known limitations

- Some older classes (`app/Http/Controllers/{Admin,artist,Customers}`), Blade views and the old
  theme assets in `public/{assets,admin-asset,customer-asset}` remain because the mobile API,
  emails, PDFs or cron commands still use them. New work goes through `app/Domain` and
  `resources/spa`.
- Card deposits through Stripe Connect are not implemented: customers pay the artist directly and
  submit a receipt or confirmation number.
- Live updates use polling (every 20 s), not server-sent events.
- The 360° studio tour editor from the redesign was not ported. Matterport/Kuula links are supported.
