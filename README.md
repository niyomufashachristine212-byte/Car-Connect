# Car Connect

Car-rental marketplace for Rwanda: **renters** book cars, **owners** list them, and an **admin** approves owners and cars and runs the platform. Pure procedural PHP (mysqli, no PDO, no OOP) + MySQL. Currency: RWF.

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
| `pages/` | Public pages: cars, car_details, login, register, logout, book, pay, plus terms, privacy, returns (cancellation, refund & return policy), faq and contact |
| `renter/` | Renter area: bookings list, booking detail (pay, cancel, confirm car received, return car, review) |
| `owner/` | Owner portal: dashboard, add/edit/delete vehicles, availability, booking requests and detail (approve, decline, hand over, confirm return, cancel), earnings, profile |
| `admin/` | Admin portal: dashboard, owner approvals (with ID check), vehicle approval/hide/feature, bookings (cancel with refund, close rental, resolve reported problems), payments and payouts, users (suspend/reactivate), categories, contact messages |
| `include/` | config, db connection, `functions.php` (helpers, auth, CSRF, car queries), header/footer |
| `assets/` | CSS and JS |
| `database/` | `schema.sql`, `install.php` (schema + demo data) |

## Status

- [x] Phase 1 — foundation, auth, top nav with search/filter/categories, hero, listings, car details, booking request with overlap check
- [x] Phase 2 — admin: approve owners and cars, manage users, bookings, refunds, categories and support messages
- [x] Phase 3 — owner portal: add/view vehicles, booking requests and decisions, earnings summary
- [x] Phase 4 — rental lifecycle (pick-up, return, return confirmation), cancellations with refunds, reviews, policy pages, contact form
- [ ] Real payment provider (checkout is still a demo: payments and refunds are recorded, no money moves)

## Booking lifecycle

`pending` → owner approves (`accepted`) or declines (`rejected`) → renter pays (`paid`) → on the pick-up date the renter confirms *"I have received the car"* or the owner records the hand-over (`active`) → renter submits *"Return car"*, optionally reporting a problem (`return_requested`) → owner confirms the car is back (`completed`) → renter can leave a review.

Cancellations (`cancelled`): free before payment; after payment the renter gets 100% back up to `FREE_CANCEL_HOURS` (48 h) before pick-up and `LATE_CANCEL_REFUND` (50%) after that, until the car is received. Owner and admin cancellations refund in full (admins can set a different amount). The commission is recalculated on the amount kept. Rules are in `include/config.php` and explained to users on `pages/returns.php`.

Owner notifications are live summaries of new requests and returned cars, not a stored notification history.

## Upgrading an existing database

Run `php database/install.php` again: it adds the new booking columns, the `return_requested` status and the `contact_messages` table without touching existing data.
