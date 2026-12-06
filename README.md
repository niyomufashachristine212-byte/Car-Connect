# Car Connect

Car-rental marketplace for Rwanda: **renters** book cars, **owners** list them, and an **admin** approves owners/cars and manages the platform. Pure procedural PHP (mysqli, no PDO, no OOP) + MySQL. Currency: RWF.

## Setup

1. Copy `include/db_config.example.php` to `include/db_config.php` and enter your MySQL credentials (the file is git-ignored; use a dedicated DB user, not `root`).
2. Create the database (`CREATE DATABASE car_connect CHARACTER SET utf8mb4;`).
3. Create tables and load demo data:

   ```powershell
   php database/install.php
   ```

   Use `php database/install.php --reset` to drop every table and reload the demo data (dev only).

   Seed car photos live in `assets/images/cars/`; owner-uploaded JPG, PNG, and WebP photos (up to five, 5 MB each) are stored in `uploads/cars/` and registered in the `car_images` table. Owner submissions start as pending and stay hidden from renters until approved. The home-page hero uses transparent PNG cut-outs from `assets/images/hero/`: name a PNG after a car's photo in `assets/images/cars/` (e.g. `bmw-x5.png`), run `php database/install.php --reset`, and that car is featured in the hero (`cars.is_featured` / `cars.hero_image`).

   Demo accounts (admin / owner / renter) and their shared password are defined at the top of `database/install.php` — local development only.
4. Run the site:

   ```powershell
   php -S localhost:8000 -t .
   ```

   then open <http://localhost:8000>.

## Structure

| Path | Purpose |
|---|---|
| `index.php` | Home page entry (hero, categories, top-rated cars) |
| `pages/` | Public pages: cars, car_details, login, register, logout, book |
| `renter/` | Renter area (my bookings) |
| `owner/` | Owner dashboard, vehicle upload/details, bookings, and earnings |
| `include/` | config, db connection, `functions.php` (helpers, auth, CSRF, car queries), header/footer |
| `assets/` | CSS and JS |
| `database/` | `schema.sql`, `install.php` (schema + demo data) |

## Status

- [x] Phase 1 — foundation, auth, top nav with search/filter/categories, hero, listings, car details, booking request with overlap check
- [ ] Phase 2 — admin: approve owners and cars, manage users
- [x] Phase 3 — owner portal: add/view vehicles, booking requests and decisions, earnings summary
- [ ] Phase 4 — payments, reviews, notifications, hardening

Owner booking notifications currently reflect pending requests; they are live summaries rather than a persistent notification history. Payment totals use paid payment records (the checkout flow is currently a demo).
