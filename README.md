# JG-DevPortfolio — Personal Coding Portfolio, CMS & REST API

A database-driven, fully responsive editorial personal coding portfolio, built-in Admin CMS, and RESTful JSON API for **John Roziller T. Gomisong** (BSCS 3rd Year at Western Mindanao State University, Project Manager at StuckOnStack).

Built strictly with **zero frameworks and zero external code libraries**:
- **Backend**: Pure PHP 8 (PDO prepared statements, hardened PHP Sessions, Bearer Token API auth, CSRF protection, `finfo` upload validation, custom XSS-safe Markdown-lite parser)
- **Database**: MySQL (`utf8mb4`, 8 normalized tables with foreign keys & indexes)
- **Frontend**: Pure CSS3 (Custom Properties, Editorial light & obsidian dark themes, responsive mobile card tables, slide-over drawers) + Pure Vanilla ES6 JavaScript (`dt`-normalized spring physics, 3D curved showcase carousel, `fetch()` API client) + inline SVGs

---

## Quick Setup

### Option A: XAMPP (Apache + MySQL + phpMyAdmin)
1. Copy this folder into `C:\xampp\htdocs\portfolio` (or keep any folder name — `BASE_URL` is detected automatically).
2. Start **Apache** and **MySQL** in XAMPP Control Panel.
3. Open `http://localhost/phpmyadmin`, go to **Import**, and import `database/portfolio.sql`.
4. Visit `http://localhost/portfolio/` in your browser.

### Option B: PHP Built-In Server + Local MySQL
1. Ensure MySQL is running on `127.0.0.1:3306` (credentials configurable in `config/config.php`).
2. Import and seed the database via CLI:
   ```bash
   php database/setup.php
   ```
3. Start the local server:
   ```bash
   php -S localhost:8000
   ```
4. Visit `http://localhost:8000/`.

---

## Admin CMS Access (Hidden URL)

There is intentionally **no public login link** on the portfolio pages. Navigate directly to:
- **URL**: `/admin/login.php`
- **Default Username**: `roziller` (or `johnrozillergomisong@gmail.com`)
- **Default Password**: `Admin@2028`

*(Change your password anytime inside `/admin/settings.php`.)*

---

## Features & Editable Database Modules

| Module | Public View | Admin CMS (Connected to API) | REST API Endpoint |
|---|---|---|---|
| Auth & Bearer Tokens | — | `/admin/login.php`, `/admin/api.php` | `/api/auth.php` |
| Profile, Bio, Avatar, Resume PDF | `index.php`, `download_resume.php` | `/admin/profile.php` | `/api/profile.php` |
| Social Links | `index.php`, Footer | `/admin/profile.php#socials` | `/api/socials.php` |
| Projects Showcase | `index.php#projects`, `project.php` | `/admin/projects.php` | `/api/projects.php` |
| Grouped Skills & Proficiency Bars | `index.php#skills` | `/admin/skills.php` | `/api/skills.php` |
| Experience & Education Timeline | `index.php#experience` | `/admin/experience.php` | `/api/experience.php` |
| Contact Form & Admin Inbox | `index.php#contact` | `/admin/messages.php` | `/api/messages.php` |
| Theme Default, Accent Color & Password | Site-wide CSS variables | `/admin/settings.php` | `/api/profile.php` |

---

## Testing the System API with Postman

1. Open **Postman** -> click **Import** -> select `postman/Portfolio_API.postman_collection.json` (you can also download it directly from `/admin/api.php`).
2. Check the collection variable `base_url`:
   - PHP built-in server: `http://127.0.0.1:8088` (pre-configured)
   - XAMPP: `http://localhost/JG-DevPortfolio` (match your `htdocs` folder name)
3. Run **`1. Auth -> POST Login (Auto-Saves Token)`** — it authenticates against MySQL (`users` + `api_tokens`) and automatically saves the returned Bearer token into `{{token}}`!
4. Run any **`GET`**, **`POST`**, **`PUT`**, **`PATCH`**, or **`DELETE`** request across all folders. Changes made in Postman immediately reflect in the public portfolio and `/admin/` CMS (and vice versa, since the CMS calls these exact same `/api/*.php` endpoints via vanilla JS `fetch()`).
