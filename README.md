<div align="center">

# Tashawan EXPO — Exhibitions Platform

**Official website and content-management system for Tashawan, an international exhibitions platform serving Iraq and the Kurdistan Region.**

[![Live site](https://img.shields.io/badge/live-tashawan.net-0B5ED7?style=flat-square)](https://www.tashawan.net)
![PHP](https://img.shields.io/badge/PHP-7.4+-777BB4?style=flat-square&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-4479A1?style=flat-square&logo=mysql&logoColor=white)
![Bootstrap](https://img.shields.io/badge/Bootstrap-5-7952B3?style=flat-square&logo=bootstrap&logoColor=white)
![Languages](https://img.shields.io/badge/languages-Kurdish%20·%20Arabic%20·%20English-555?style=flat-square)

</div>

---

## Overview

Tashawan helps businesses discover international trade shows and connect with exhibitors. The public site showcases exhibitions, news, services and partners in three languages, and a Kurdish-language admin panel lets staff manage all of it.

## Features

**Public website**
- Homepage with hero video, exhibition listings, news ticker, partners and media
- International exhibitions with search plus country and category filters
- Exhibition detail pages, news, services, information/blog
- Photo gallery, videos and 3Expo videos
- Full **RTL / LTR** layout that follows the selected language (Kurdish, Arabic, English)
- Responsive design with a mobile bottom navigation bar

**Admin panel** (`/admin`)
- Dashboard with content counts
- Manage exhibitions, news, services, blog, photos, videos, 3Expo videos and partners
- Hero video and homepage side-photo management
- News ticker content
- Multilingual countries and categories with sort order
- Password-protected login with hashed passwords
- Expired exhibitions are automatically set to inactive

## Tech stack

| Layer | Technology |
|-------|------------|
| Backend | PHP (PDO) |
| Database | MySQL / MariaDB (`utf8mb4`) |
| Frontend | HTML, CSS, JavaScript, Bootstrap 5, Bootstrap Icons |
| Hosting | Apache shared hosting (Hostinger) |

## Getting started

```bash
git clone https://github.com/BreenAhmed/tashawan-exhibitions-platform.git
cd tashawan-exhibitions-platform
```

1. Create a `utf8mb4` database and import the structure:
   ```bash
   mysql -u USER -p DATABASE < database/schema.sql
   ```
2. Create your local credentials file (it is git-ignored):
   ```bash
   cp includes/secrets.example.php includes/secrets.php
   ```
   Fill in `DB_HOST`, `DB_NAME`, `DB_USER` and `DB_PASS`.
3. Make `uploads/` writable and serve the folder with Apache + PHP.

See [docs/HERO_VIDEO_README.md](docs/HERO_VIDEO_README.md) for hero video setup.

## Project structure

```
├── admin/            Admin panel (CRUD for all content)
├── assets/           CSS, JS, fonts
├── includes/         Config, queries, language loader
├── languages/        ku.php · ar.php · en.php
├── database/         schema.sql
├── uploads/          Media uploaded from the admin
└── *.php             Public pages (exhibitions, news, gallery, videos …)
```

## Security

Credentials are never committed — they live in `includes/secrets.php` (or environment variables).

---

<div align="center">
Built by <a href="https://github.com/BreenAhmed">Breen</a> · <a href="https://www.brezzo.co">Brezzo</a>
</div>
