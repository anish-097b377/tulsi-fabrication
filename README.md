# Tulsi Fabrication — Website & Custom CMS

A premium, database-driven fabrication business website with a custom admin panel
and an integrated Lead Management System. Built with plain PHP 8.1+, MySQL/MariaDB
and vanilla HTML/CSS/JS — no build step, no Node.js, runs on any standard shared
hosting (Hostinger, cPanel, Apache).

## Requirements

- PHP 8.1+ with `pdo_mysql`, `mbstring`, `fileinfo`
- MySQL 8 / MariaDB 10.4+
- Apache with `mod_rewrite` (standard on Hostinger/cPanel)
- Write permission for the `uploads/` directory

## Quick start

1. **Create the database** — in hPanel/cPanel create a MySQL database and user,
   and grant the user all privileges on that database.
2. **Import the schema** — open phpMyAdmin, **select the database in the left
   sidebar**, then import `database.sql`. This creates all tables plus demo
   content. (The file does not create the database itself — #1046
   "No database selected" means the database was not selected first.)
3. **Upload the files** — upload everything in this folder into `public_html`
   (or a subfolder; paths are auto-detected).
4. **Configure** — edit `config/config.php` and set `DB_NAME`, `DB_USER`, `DB_PASS`.
5. **Permissions** — set `uploads/` (and its subfolders) to `755`, files to `644`.
6. **Create the first admin** — visit `https://yourdomain.com/admin/`.
   You will be redirected to the one-time setup screen to create the initial
   administrator (password is forced to be changed on first login).
7. **Point robots.txt at your domain** — replace `https://example.com/sitemap.xml`
   in `robots.txt` with your real domain.

## Configuration reference (`config/config.php`)

| Constant | Purpose |
|---|---|
| `DB_HOST/DB_NAME/DB_USER/DB_PASS` | Database credentials |
| `APP_DEBUG` | `false` in production (hides errors from visitors) |
| `BASE_URL_OVERRIDE` | Leave `''` for auto-detection; set only behind proxies/CDNs |
| `UPLOAD_MAX_BYTES` | Per-image upload limit (default 4 MB) |
| `LOGIN_MAX_ATTEMPTS` / `LOGIN_LOCK_MINUTES` | Admin login lockout policy |

## First-run admin setup

- The `users` table ships **empty** on purpose — no hardcoded credentials.
- `admin/setup.php` appears only while no admin exists, then disables itself.
- The first login forces a password change before the panel can be used.

## What the admin panel manages

- **Dashboard** — live counts (products, services, projects, leads, messages),
  14-day lead chart, lead pipeline, recent activity.
- **Products** — CRUD with categories, specifications, pricing/quote toggle,
  multi-image gallery, main-image selection, soft delete.
- **Categories** — shared by products and projects (typed categories).
- **Services** — CRUD with icon, image, SEO fields.
- **Projects** — CRUD with client, location, completion date, gallery.
- **Pages** — editable rich-text pages (About Us ships seeded).
- **Settings** — branding, logo/favicon, contact details, WhatsApp, social links,
  Maps embed, homepage content, SEO defaults, footer.
- **Leads** — every enquiry from the website lands here: pipeline statuses
  (New → Contacted → In Progress → Quotation Sent → Converted/Lost), internal
  notes, activity history, filters, search, pagination, CSV export.
- **Messages** — contact-form inbox with read/unread and delete.

## Security checklist (already implemented)

- PDO prepared statements everywhere; no string-built SQL.
- `password_hash()` / `password_verify()`; no plaintext or reversible storage.
- Hardened session cookies (HttpOnly, SameSite=Lax, Secure on HTTPS), session
  regeneration on login and password change.
- CSRF tokens on every POST form (public and admin).
- Login rate limiting with account lockout.
- Upload hardening: extension + real MIME (finfo) checks, size limits,
  randomized filenames, PHP execution blocked in `/uploads` via `.htaccess`.
- Directory-traversal-safe file operations.
- Output escaped with `htmlspecialchars()` via the `e()` helper.
- Production error display off; errors logged instead.
- `/config`, `/includes`, `database.sql` denied to the web in `.htaccess`.

## Local testing with XAMPP

1. Copy this folder to `C:\xampp\htdocs\tulsi-fabrication\`.
2. Start Apache + MySQL, open [http://localhost/phpmyadmin](http://localhost/phpmyadmin).
3. Import **`database-xampp.sql`** from the project folder — it creates and
   selects the `tulsi_fabrication` database itself (import from the phpMyAdmin
   front page, no need to pre-create anything).
4. Set `config/config.php`: `DB_USER='root'`, `DB_PASS=''`, `APP_DEBUG=true`.
5. Site: `http://localhost/tulsi-fabrication/` · First admin:
   `http://localhost/tulsi-fabrication/admin/`
6. Email sending does not work on XAMPP (no mail server) — leads still save.
   Set `APP_DEBUG=false` before uploading to Hostinger.

## Deployment to Hostinger (step by step)

1. hPanel → **Databases → MySQL Databases** → create database + user, note them.
2. Open **phpMyAdmin** → select the database → **Import** → `database.sql` → Go.
3. **Files → File Manager** → open `public_html` → upload the project ZIP → extract.
4. Edit `config/config.php` with your DB credentials; keep `APP_DEBUG=false`.
5. File Manager → `uploads` → Permissions → `755` (apply to subfolders).
6. hPanel → **Security → SSL** → install/enforce HTTPS for the domain.
7. Visit `https://yourdomain.com` to confirm the site loads, then
   `https://yourdomain.com/admin/` to create the first admin.
8. Test: submit the contact form, check Leads in admin, upload a product image,
   and confirm CSV export downloads.

## Notes & limitations

- WhatsApp click tracking is not implemented (links only); email notifications
  rely on PHP `mail()` — on shared hosting, configure an SMTP plugin/portal mail
  if deliverability matters. Leads are saved regardless of email success.
- The ZIP for deployment: compress this folder's contents (keep `.htaccess`).
- Demo products/projects use a placeholder image until you upload real photos.
