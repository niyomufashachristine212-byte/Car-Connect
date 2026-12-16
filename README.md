# Car Connect

Car-rental marketplace for Rwanda: **renters** book cars, **owners** list them, and an **admin** approves owners and cars and runs the platform. Pure procedural PHP (mysqli, no PDO, no OOP) + MySQL. Currency: RWF.

## Setup

You need PHP 8.1+ (with the `mysqli`, `fileinfo` and `mbstring` extensions) and MySQL or MariaDB running (XAMPP, Laragon or a standalone install).

1. Clone the repository and run the setup script from the project folder (on Windows you can also double-click `setup.bat`):

   ```powershell
   git clone https://github.com/niyomufashachristine212-byte/Car-Connect.git
   cd Car-Connect
   php database/setup.php
   ```

   It checks PHP, asks for your MySQL host, port, user and password, writes `include/db_config.php` (git-ignored, so every computer keeps its own), creates the `car_connect` database, creates or upgrades every table and loads the demo data into an empty database, and creates the upload folders. Non-interactive: `php database/setup.php --host=127.0.0.1 --user=root --pass=secret --db=car_connect`.

   **Safe to run again** at any time, e.g. after `git pull`: it adds new tables and columns and keeps your data. Use `php database/setup.php --reset` (or `setup.bat --reset`) to wipe every table and reload the demo data (dev only). The lower-level `php database/install.php` still works on its own when `db_config.php` already exists.

   The schema is in `database/schema.sql`; migrations and demo data are in `database/install.php`; sample KYC photos for the demo owners are in `database/seed/kyc/` and are copied into the private folder `../car_connect_private/owner_ids` (outside the website folder).

   Seed car photos live in `assets/images/cars/`; owner-uploaded JPG, PNG, and WebP photos (up to five, 5 MB each) are stored in `uploads/cars/` and registered in the `car_images` table. Owner submissions start as pending and stay hidden from renters until approved. The home-page hero uses transparent PNG cut-outs from `assets/images/hero/`: name a PNG after a car's photo in `assets/images/cars/` (e.g. `bmw-x5.png`), run `php database/install.php --reset`, and that car is featured in the hero (`cars.is_featured` / `cars.hero_image`).

   Demo accounts (admin / owner / renter) and their shared password are defined at the top of `database/install.php` — local development only.
2. Run the site:

   ```powershell
   php -S localhost:8000 -t .
   ```

   then open <http://localhost:8000>.

## Structure

| Path | Purpose |
|---|---|
| `index.php` | Home page entry (hero, categories, top-rated cars) |
| `pages/` | Public pages: cars, car_details, login, register (owners complete KYC here), logout, book, pay, notification_action, plus terms, privacy, returns (cancellation, refund & return policy), faq and contact |
| `renter/` | Renter area: bookings list, booking detail (pay, cancel, confirm car received, return car, review), notifications |
| `owner/` | Owner portal: dashboard, add/edit/delete vehicles, availability, booking requests and detail (approve, decline, hand over, confirm return, cancel), earnings, profile with KYC details, notifications |
| `admin/` | Admin portal: dashboard, owner approvals with a KYC review page (`admin/owner.php`: ID, date of birth, address, ID front/back and selfie; approve, or reject with a reason), vehicle approval/hide/feature, bookings (cancel with refund, close rental, resolve reported problems), payments and payouts, users (suspend/reactivate), categories, contact messages |
| `include/` | config, db connection, `functions.php` (helpers, auth, CSRF, car queries, `notify()`), header/footer, `notification_bell.php` (navbar bell + popover), `notifications_list.php` |
| `assets/` | CSS and JS |
| `database/` | `schema.sql`, `install.php` (schema + demo data) |

## Status

- [x] Phase 1 — foundation, auth, top nav with search/filter/categories, hero, listings, car details, booking request with overlap check
- [x] Phase 2 — admin: approve owners and cars, manage users, bookings, refunds, categories and support messages
- [x] Phase 3 — owner portal: add/view vehicles, booking requests and decisions, earnings summary
- [x] Phase 4 — rental lifecycle (pick-up, return, return confirmation), cancellations with refunds, reviews, policy pages, contact form
- [x] Phase 5 — stored notifications with a navbar bell for every role, full vehicle details (specs, features, insurance, pick-up address, minimum rental), owner KYC at registration
- [ ] Real payment provider (checkout is still a demo: payments and refunds are recorded, no money moves)

## Booking lifecycle

`pending` → owner approves (`accepted`) or declines (`rejected`) → renter pays (`paid`) → on the pick-up date the renter confirms *"I have received the car"* or the owner records the hand-over (`active`) → renter submits *"Return car"*, optionally reporting a problem (`return_requested`) → owner confirms the car is back (`completed`) → renter can leave a review.

Cancellations (`cancelled`): free before payment; after payment the renter gets 100% back up to `FREE_CANCEL_HOURS` (48 h) before pick-up and `LATE_CANCEL_REFUND` (50%) after that, until the car is received. Owner and admin cancellations refund in full (admins can set a different amount). The commission is recalculated on the amount kept. Rules are in `include/config.php` and explained to users on `pages/returns.php`.

## Notifications

Every event in the lifecycle calls `notify()` (or `notify_admins()`) and stores a row in `notifications`: new request, approval, decline, payment, refund, pick-up, return, review, cancellations, car and owner review decisions, KYC submissions and contact messages. Each signed-in user sees a bell in the top navigation bar (not the sidebar) with the unread count and the latest six items; the full list is at `renter/`, `owner/` or `admin/notifications.php` with an Unread filter, mark read/unread, delete, mark all as read and clear read.

## Owner KYC

Choosing *"I own a car"* at sign-up asks for ID type, 16-digit national ID (or passport number), date of birth (18+), district, home address, photos of the ID front, back (not needed for passports) and a selfie holding the ID. Photos are stored outside the web root and served only to the owner and admins. Admins can approve only a complete KYC and must give a reason to reject; the owner sees the reason, fixes it in *My profile*, and the account goes back to *pending* for review.

Vehicles need full details: brand, model, year, plate, category, colour, transmission, fuel, engine, seats, doors, mileage, at least one feature, insurance cover, daily price, minimum rental days, city, pick-up address, a description of at least 30 characters and 1–5 photos.

## Upgrading an existing database

Run `php database/install.php` again: it adds the new booking columns, the `return_requested` status, the `contact_messages` and `notifications` tables, the new vehicle detail columns and the KYC columns without touching existing data. Owners approved before KYC existed keep their status; owners still pending must upload their documents from *My profile* before they can be approved.
