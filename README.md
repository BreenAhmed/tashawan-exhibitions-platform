# Tashawan EXPO
Official website and content-management system for **Tashawan** (also styled Tashwan Group) — an international exhibition platform serving Iraq and the Kurdistan Region.
Live site: [www.tashawan.net](https://www.tashawan.net)
The public site helps businesses discover trade shows, news, services, and partners. A Kurdish-language admin panel lets staff manage that content in **Kurdish (Sorani)**, **Arabic**, and **English**.
## Features
### Public website
- Homepage with hero video, exhibition listings, news ticker, partners, and media
- International exhibitions with search, country, and category filters
- Exhibition detail pages
- News, services, information/blog, photo gallery, videos, and 3Expo videos
- Partners, about, and contact pages
- RTL/LTR layout that follows the selected language
- Responsive design with a mobile bottom navigation bar
### Admin panel (`/admin`)
- Dashboard with content counts
- CRUD for exhibitions, news, services, blog/information, photos, videos, 3Expo videos, partners, and homepage side photos
- Hero video management
- News ticker content
- Countries and categories (multilingual names and sort order)
- Password-protected login (`users` table, hashed passwords)
Expired exhibitions are automatically marked inactive when listings are loaded.
## Tech stack
| Area | Technology |
| --- | --- |
| Backend | PHP (PDO / MySQL) |
| Database | MySQL / MariaDB (`utf8mb4`) |
| Frontend | HTML, CSS, JavaScript, [Bootstrap 5](https://getbootstrap.com/) |
| Icons | Bootstrap Icons |
| Hosting | Typical LAMP / shared hosting (e.g. Apache + PHP + MySQL) |
No Node.js build step is required. Static assets live in `assets/`.
## Requirements
- PHP 7.4+ (PDO MySQL extension)
- MySQL 5.7+ or MariaDB 10+
- Apache (or another server that can serve PHP)
- Writable `uploads/` directory for media
Local development commonly uses XAMPP, MAMP, or similar.
## Getting started
1. Clone the repository into your web root:
   ```bash
   git clone https://github.com/YOUR_USERNAME/YOUR_REPO.git
   ```
2. Create a MySQL database (utf8mb4) and import the dump:
   ```bash
   mysql -u YOUR_USER -p YOUR_DATABASE < u100517965_tashawandb.sql
   ```
   Additional tables (news, videos, hero videos, and others) may be created automatically the first time the related admin pages run.
3. Copy database settings into `includes/config.php`. Use your own host, database name, user, and password. Do not commit production credentials.
   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'your_database');
   define('DB_USER', 'your_user');
   define('DB_PASS', 'your_password');
   ```
   The default connection string includes a XAMPP Unix socket. For most production hosts, connect by hostname only:
   ```php
   $pdo = new PDO(
       "mysql:host=".DB_HOST.";dbname=".DB_NAME.";charset=utf8mb4",
       DB_USER,
       DB_PASS,
       array(PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4")
   );
   ```
4. Make sure `uploads/` exists and is writable by the web server.
5. Open the site in the browser, for example `http://localhost/public_html/`.
6. Open the admin panel at `/admin/login.php` and sign in with a user from the `users` table.
## Languages
Language is stored in the session and can be switched with `?lang=ku`, `?lang=ar`, or `?lang=en`.
| Code | Language | Direction |
| --- | --- | --- |
| `ku` | Kurdish (Sorani) | RTL |
| `ar` | Arabic | RTL |
| `en` | English | LTR |
UI strings live in `includes/languages.php` and `languages/{ku,ar,en}.php`. Most content tables store `_ku`, `_ar`, and `_en` columns.
## Project structure
```text
.
├── index.php                 # Homepage
├── exhibitions.php           # Exhibition listings
├── exhibition_detail.php
├── news.php / news_detail.php
├── services.php
├── information.php / information_detail.php
├── gallery.php / videos.php / 3expo_videos.php
├── partners.php / about.php / contact.php
├── admin/                    # Admin dashboard and CRUD
├── assets/                   # CSS and JavaScript
├── includes/                 # Config, queries, language helpers
├── languages/                # Translation files
├── uploads/                  # Uploaded media
└── u100517965_tashawandb.sql # Database dump
```
## Configuration notes
- Database credentials belong only in `includes/config.php` (or environment variables if you later extract them). Rotate any credentials that were ever committed to git.
- Keep `uploads/` out of version control when it contains user media.
- `HERO_VIDEO_README.md` documents the homepage hero video admin flow.
## License
Proprietary. All rights reserved by Tashawan unless otherwise stated.