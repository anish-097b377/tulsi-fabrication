# Tulsi Fabrication CMS — Build Report

## 1. Feature list

### Public website (all content from MySQL)
- Home: hero (editable), stats, company intro, featured products, services index,
  featured projects (dark section), why-choose-us, testimonials, CTA band.
- About Us: database-driven rich-text page (`pages` table) + mission/vision cards.
- Products: listing with category pills, search, pagination; detail pages with
  gallery, specifications table, price / "Price on request", quote-enquiry form
  (creates a lead), related products.
- Services: listing + detail pages with enquiry form (creates a lead).
- Projects: portfolio listing with project-category filters; detail pages with
  gallery, client/location/date facts, project enquiry form (creates a lead).
- Contact: contact cards, Maps embed (optional), validated contact form
  (saves a message **and** creates a lead), WhatsApp deep links + floating button.
- Custom 404 page, XML sitemap (`/sitemap.xml`), robots.txt, canonical URLs,
  Open Graph tags, per-page meta from DB with sensible defaults.

### Admin panel (`/admin`)
- First-run setup screen (only while no admin exists), forced password change,
  change-password page, secure logout.
- Dashboard with live DB counters, 14-day lead chart, pipeline breakdown,
  recent leads/messages, most-enquired products.
- Products, Categories, Services, Projects: full CRUD, search, status filter,
  pagination, featured flags, published/draft, soft delete (products/projects),
  multi-image upload with main-image selection and per-image delete.
- Pages editor (TinyMCE 6 via jsDelivr CDN, free — no API key).
- Settings: branding (logo/favicon upload), contact details, WhatsApp number,
  social URLs, Maps embed, homepage hero/intro/stats/why-us/testimonials/CTA,
  SEO defaults, footer.
- Leads: list with status/source/date/search filters, pipeline stat cards,
  detail view with status updates, internal notes, activity history, archive,
  soft delete, CSV export (UTF-8 BOM for Excel).
- Messages: inbox with unread highlighting, auto-read on open, read/unread
  toggle, delete, search.

### Lead Management System
- Sources captured: `contact_form`, `product_enquiry`/`quote_request` (product
  pages), `service_enquiry`, `project_enquiry`.
- Every enquiry is persisted first; optional email notification runs after and
  can never prevent a save. Spam (honeypot + link-stuffing heuristics) is
  rejected without storage on contact, silently accepted-and-dropped on other
  forms to avoid tipping off bots.
- Dedupe window: identical email+phone+source+reference within 10 minutes
  updates nothing new (prevents double-post duplicates).
- Statuses: new, contacted, in_progress, quotation_sent, converted, lost,
  archived — with activity log entries on every change.

## 2. Architecture

- `config/config.php` — the only file to edit on deployment.
- `includes/init.php` — single bootstrap: error handling, hardened session,
  base-URL detection, library loading. Every entry point requires it once.
- `includes/db.php` — one lazy PDO singleton (`db()`) plus `db_all/db_one/db_val`
  helpers; emulated prepares off.
- `includes/functions.php` — escaping (`e()`), settings cache (one query per
  request), URL builder, formatting, WhatsApp/logo/image helpers.
- `includes/auth.php` — session-bound admin authentication, lockout, guards
  (`require_login`, `require_admin`, `enforce_password_change`).
- `includes/csrf.php`, `validation.php`, `upload.php`, `slug.php`,
  `pagination.php` — focused, reusable utilities.
- `includes/lead-capture.php` — the single funnel for all enquiries.
- Public pages are thin controllers: fetch → validate → render via shared
  `includes/header.php` / `footer.php`. Admin pages share
  `admin/includes/header.php` / `footer.php` and common list/edit patterns.

## 3. Database schema (13 tables)

| Table | Purpose |
|---|---|
| `users` | Admin accounts; lockout counters; forced-change flag. No seeded user. |
| `categories` | Typed (`product`/`project`) categories, slugs, soft delete. |
| `products` | FK `category_id`, unique slug, specs, price/quote flag, soft delete. |
| `product_images` | FK cascade; `is_main`, `sort_order`. |
| `services` | Unique slug, icon, image, soft delete. |
| `projects` | FK `category_id`, client/location/date, soft delete. |
| `project_images` | FK cascade; same pattern as product images. |
| `pages` | Editable static pages (About seeded). |
| `settings` | Key/value store for all site configuration and homepage content. |
| `contact_messages` | Contact inbox with read flag, IP/UA, soft delete. |
| `leads` | The enquiry pipeline: source, reference (type+id+title), status, IP. |
| `lead_notes` | Internal notes (FK cascade). |
| `lead_activity` | Status-change/note history (FK cascade). |

Indexes cover every list query (status+deleted_at composites, created_at,
source, email, reference). Foreign keys use `SET NULL` for categories and
`CASCADE` for child image/note tables.

## 4. Security implementation

- **SQL injection** — 100% prepared statements; identifiers are never built
  from input (whitelisted in `unique_slug`).
- **Passwords** — `password_hash(PASSWORD_DEFAULT)` / `password_verify`;
  constant-time comparison path for unknown users; failed-login delay.
- **Sessions** — HttpOnly, SameSite=Lax, Secure when HTTPS, strict mode,
  regeneration on login/password change, user-agent binding check.
- **CSRF** — token per session, rotated on login, verified on every POST.
- **XSS** — every dynamic echo passes through `e()`; rich-text fields are
  admin-only content.
- **Uploads** — extension whitelist + `finfo` MIME verification, 4 MB cap,
  random 32-hex filenames, `uploads/.htaccess` blocks script execution and
  removes handlers; `safe_upload_path()` blocks traversal.
- **Rate limiting** — 5 failed logins → 15-minute account lock.
- **Info leaks** — display_errors off in production, error logging on,
  config/includes/directories denied in `.htaccess`, directory listing off,
  security headers set.

## 5. Performance

- One DB connection per request; settings read once and cached statically.
- Indexed queries with LIMIT/OFFSET pagination on all lists.
- No JS frameworks: ~2 KB of vanilla JS per side; fonts and TinyMCE load only
  where used (admin editors only).
- `loading="lazy"` on all non-hero imagery; SVG placeholder avoids broken imgs.
- Apache caching headers + gzip in `.htaccess`; CSS is a single file per side.
- Subtle CSS-only reveal animations gated behind `prefers-reduced-motion`.

## 6. Testing performed (evidence-based)

- `php -l` syntax check executed against **all 48 PHP files** — clean.
- Schema imported into MariaDB (clean `database.sql` import verified twice,
  including a drop-and-reimport cycle); all 13 tables created; seed data inserted.
- Site booted with the PHP built-in server against the real database:
  - Homepage, About, Products (with category filter + search), product detail,
    Services, service detail, Projects (with category filter), project detail,
    Contact, sitemap.xml — all HTTP 200 with live database content.
  - Unknown product/service/project slugs return HTTP 404 via the custom page.
- Admin auth flow executed end-to-end over HTTP:
  - Logged-out access to any admin page redirects to login.
  - `/admin/setup.php` created the first admin (bcrypt hash, role admin,
    `must_change_password=1`), then permanently redirected away.
  - Login succeeded; dashboard rendered live counters; change-password POST
    cleared `must_change_password`.
  - Login lockout verified: 5 wrong passwords set `locked_until` (+15 min) and
    the 6th attempt was refused.
- Forms executed over HTTP with CSRF tokens:
  - Contact form stored a message **and** created a lead; an immediate duplicate
    POST created **no** second lead (10-minute fingerprint dedupe window — two
    fingerprint bugs were found and fixed during this test).
  - Product quote, service enquiry and project enquiry each created a lead with
    the correct source and product/service/project reference.
  - POST without a CSRF token → HTTP 403.
- Admin lead management: status update, internal note, and two `lead_activity`
  history entries written and read back from the database.
- CSV export returned a valid UTF-8-BOM CSV (header + one row per lead).
- Upload hardening: `upload_image()` rejects files that did not arrive through
  a real HTTP upload (`is_uploaded_file` guard verified); traversal guard
  (`safe_upload_path`) rejects `../../` paths; extension + finfo MIME checks
  sit in front of storage, and `uploads/.htaccess` blocks script execution.
- Production error handling verified: invalid DB credentials yield a clean
  "Service temporarily unavailable." page with nothing leaked, error logged.
- Known sandbox limits: Apache `.htaccess` rewrites/headers were verified by
  inspection, not on a live Apache server; the browser upload widget was not
  exercised (PHP disallows simulating real uploads from tests by design).

## 7. Known limitations

- Email uses `mail()`; no SMTP client (keep shared-host constraints). Delivery
  failure never loses a lead.
- WhatsApp click tracking is link-only (documented as impractical without JS
  beacons; left out deliberately).
- Single admin role + editor role exist; per-permission granularity is future work.
- WebP conversion on upload not implemented (WebP uploads are accepted).
- The admin brand-color setting is stored but the public CSS accent is fixed in
  `style.css` `--accent`; changing it site-wide is a one-line CSS edit.

## 8. Future enhancements

- SMTP via PHPMailer for reliable notifications.
- Image resize/WebP conversion via GD at upload time.
- Role-based permissions for editors.
- Lead follow-up reminders and email-replies-to-lead threading.
- Multi-language support.
- REST endpoint for WhatsApp click beacons if tracking is later required.
