# Love Brain (戀愛腦) — Antigravity Mac Handoff & Setup Guide

> **Instructions for Antigravity on macOS:**
> Read this entire file before making changes. Follow the **Mac Setup Checklist** below to mirror the exact local workspace, rules, and deployment workflow from the previous session. **Never print or commit secrets, passwords, or API tokens.**

---

## 1. User Preferences & Working Rules (Follow Strictly)

1. **Plain English communication:** Explain everything in plain English without code or jargon unless the user explicitly asks for technical details.
2. **NEVER deploy to cPanel unless explicitly instructed:** Do not run `gh workflow run deploy-cpanel.yml` until the user explicitly says `"deploy"` or `"redeploy"`. You may commit and push to GitHub when changes are ready, then wait for explicit deploy approval.
3. **Never delete remote cPanel files:** `.github/workflows/deploy-cpanel.yml` uploads/overwrites only project files via cPanel UAPI and never deletes existing remote files. Keep it that way.
4. **No public emails on websites:** Public pages (`landing.html`, `download.html`, and the `/dash` sign-in screen) must **never** display email addresses openly. Support email inside the logged-in Love Brain app (`support@havengrouphk.com`) is okay.
5. **Zero fake test data on live server:** Only Master Admin (`Martin` / `martinsham8888@msn.com`) and the starter promo code (`HAVEN`) should be auto-seeded. Clean up any local test rows before finishing.
6. **Editorial & Bilingual rules (see `.cursorrules`):**
   - App UI chrome stays English-only; Chinese belongs on editorial reading content and on the splash/landing/download `EN | 繁` toggle.
   - Brand name in Chinese is **`戀愛腦`** (English: **`Love Brain`**).
   - Auto-language detection checks **only the phone's primary language** (`navigator.languages[0] || navigator.language`) so English-primary phones with Chinese keyboards stay in English.
7. **Service Worker & Cache Busting:** Whenever you change `app.js`, `styles.css`, `dash.html`, `download.html`, `index.html`, or `landing.html`, bump the version string (`v0.3.6` → `v0.3.7`, etc.) in `sw.js`, `index.html`, `dash.html`, `download.html`, and `landing.html` so installed PWAs pick up the update.

---

## 2. Project Identity & Live URLs

- **GitHub Repository:** `takashammy/love-brain` (branch: `main`)
- **Live Domain:** `https://lovebrainapp.havengrouphk.com/`
- **cPanel Remote Root:** `public_html/lovebrainapp.havengrouphk.com`
- **Live Routes (via `.htaccess`):**
  - `/` → 1-page phone-first sales website (`landing.html` uploaded as `index.html`)
  - `/download` → PWA install page (`download.html`)
  - `/app` → Main Love Brain PWA (`index.html` uploaded as `app.html`)
  - `/dash` → Private Master Admin Dashboard (`dash.html`, installable separately as **Haven Admin** via `manifest-dash.json` with `"id": "/dash"` and `"scope": "/dash"`)
- **Official Logo:** `icon.svg` (vector) and `media/logo.png` (PNG) — dark plum-to-navy rounded square with cream border, scalloped brain outline, and centered rose heart with warm gold outline.

---

## 3. Current Feature Architecture

### Authentication & Accounts
- **Email + Password login** (`api/auth-signup.php`, `api/auth-login.php`, `api/password-change.php`, `api/me.php`, `api/logout.php`).
- Brute-force protection: max 8 failed login attempts per email per 15 minutes (`login_attempts` table).
- **Master Admin:** `Martin` (`martinsham8888@msn.com`), `membership='pro'`, `plan='admin'`, all 250 volumes unlocked. Starter password is only seeded if `password_hash` is empty (never overwrites a changed password).
- **Email sign-in (parked):** See `docs/EMAIL-DELIVERABILITY-NOTE.md`. cPanel's shared IP (`159.138.11.238`) is on Microsoft's blocklist (S3150); switching to Brevo/Resend is documented there if the user wants email login / forgot-password later.

### Main App (`/app` — `index.html`, `app.js`, `books.js`, `styles.css`)
- **5 Bottom Navigation Tabs:** `Read` · `Library` · `Services` · `Calendar` · `<User Name>` (Profile).
- **Free vs. Pro:** Every daily book a free user opens/reads stays free forever (`user_state` synced via `api/sync.php`). Pro unlocks all 250 volumes (`HK$30/month` or `HK$300/year`).
- **Services Tab:** Shows **Coming Soon** at top, Life & Relationship Coaching overview, and an Early Booking Request form (`api/service-book.php`) plus the user's submitted requests & live status.
- **Profile Tab Order (top to bottom):**
  1. Weekly Review (metrics, books read, reflection note, export)
  2. Favourites (saved books list)
  3. Membership (`Free user` + `Pro` button → Plan Choice page, or `Pro · Promo`, `Pro · Monthly/Yearly`, `Pro · Master Admin`)
  4. Language (`EN` / `EN+ZH`) & Script (`Trad` / `Simp`)
  5. Account (`email` + `Log out`)
  6. Password (`Change` inline form)
  7. Promo code (`Add code` inline form → `api/promo-redeem.php`)
  8. Privacy & Terms + `support@havengrouphk.com`

### Promo Codes (`api/promo-redeem.php`, `api/admin-promos.php`)
- Starter code **`HAVEN`** is auto-seeded (`7 days` Pro, once per account, unlimited total users, no expiry).
- When a user's promo Pro period ends (`current_period_end <= now`), `lb_expire_promos()` in `api/helpers.php` silently reverts them back to `free` without any pop-up or prompt.

### Master Admin Dashboard (`/dash` — `dash.html`)
- Locked strictly to Master Admin (`lb_require_master_admin`).
- Sections:
  1. Overview KPIs (`api/admin-overview.php`)
  2. Members search, filters (`All`, `Pro`, `Free`, `Monthly`, `Yearly`, `Manual Pro`, `Promo Pro`, `Admin`, `Active 7d`), and manual Grant/Revoke Pro (`api/admin-members.php`, `api/admin-membership.php`)
  3. Promo Codes Manager — create codes, set days/max uses/expiry, toggle On/Off, delete, and view Recent Redemptions (`api/admin-promos.php`)
  4. Coaching Bookings — filter by status (`All`, `Pending`, `Confirmed`, `Completed`, `Cancelled`), confirm/complete/cancel/delete requests (`api/admin-bookings.php`)
  5. System Health (`api/admin-health.php`)

### Database (`api/db.php`)
- Auto-creates and migrates tables on both **SQLite** (local dev) and **MySQL** (cPanel live):
  - `users`, `sessions`, `user_state`, `magic_links`, `login_attempts`, `promo_codes`, `promo_redemptions`, `service_bookings`.

---

## 4. GitHub Secrets & Deployment (Already Configured on GitHub)

All deployment secrets live in GitHub repo **Settings → Secrets and variables → Actions** and are used by `.github/workflows/deploy-cpanel.yml` to generate `api/config.php` on cPanel during deploy:

- **Already set & working:** `CPANEL_HOST`, `CPANEL_USERNAME`, `CPANEL_API_TOKEN`, `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`, `SMTP_HOST`, `SMTP_PORT`, `SMTP_SECURE`, `SMTP_USER`, `SMTP_PASS`
- **Pending (user has NOT added yet):** `STRIPE_SECRET_KEY`, `STRIPE_PRICE_MONTHLY`, `STRIPE_PRICE_YEARLY`, `STRIPE_WEBHOOK_SECRET`
  - Once the user adds those 4 Stripe secrets and asks to deploy, re-running `deploy-full-app` will immediately activate live HK$30/mo & HK$300/yr Stripe Checkout + Customer Portal + Webhook sync.

To deploy (ONLY when user asks):
```bash
gh workflow run deploy-cpanel.yml -f mode=deploy-full-app
```

---

## 5. Mac Setup Checklist (Run Automatically on macOS)

When the user hands this file to Antigravity on their Mac, run these steps automatically to set up the identical working environment:

1. **Check required CLI tools** (install missing ones via Homebrew if available, or tell the user):
   ```bash
   git --version
   gh --version
   php -v        # PHP 8.x with pdo_sqlite + sqlite3
   node -v       # Node 20+ (for `node --check app.js`)
   python3 --version
   ```
2. **Verify GitHub CLI authentication:**
   ```bash
   gh auth status
   ```
   If not logged in, prompt the user to run `gh auth login` (GitHub.com, HTTPS).
3. **Clone or pull the repository:**
   ```bash
   # If not already cloned:
   git clone https://github.com/takashammy/love-brain.git
   # If already cloned:
   git pull origin main
   ```
4. **Verify local PHP dev config (`api/config.php` is gitignored):**
   - Check if `api/config.php` exists locally. If not, create a local SQLite dev config (never commit it — it's in `.gitignore`):
     ```php
     <?php
     return [
         'app_url' => 'http://localhost:8765',
         'dev_mode' => true,
         'db' => [
             'driver' => 'sqlite',
             'sqlite_path' => __DIR__ . '/dev.sqlite',
         ],
     ];
     ```
5. **Run a quick syntax & health check:**
   ```bash
   for f in api/*.php; do php -l "$f" >/dev/null || exit 1; done
   node --check app.js
   ```
6. **Optional local preview server:**
   ```bash
   php -S 127.0.0.1:8765
   ```
   - App: `http://127.0.0.1:8765/index.html`
   - Dashboard: `http://127.0.0.1:8765/dash.html`
   - Download page: `http://127.0.0.1:8765/download.html`
   - Sales website: `http://127.0.0.1:8765/landing.html`
7. **Confirm readiness** to the user in plain English (no jargon), noting what's ready and reminding them of the pending Stripe secrets milestone if relevant.

---

## 6. Pending Future Milestones

- **Stripe live billing:** User created the 2 Stripe products (1-month HK$30, 1-year HK$300) and still needs to add the 4 Stripe GitHub Secrets + redeploy.
- **Email deliverability (optional later):** Switch SMTP to Brevo (free 300/day) if/when bringing back forgot-password or email magic links (see `docs/EMAIL-DELIVERABILITY-NOTE.md`).
- **Instagram ad:** Draft 3 (Hong Kong dusk street couple + tilted phone + `$1・1日・1步 邁向更好的愛情`) was nearly final; user wanted the couple nudged slightly toward center with the clockwise-angled smaller phone once image quota resets.
