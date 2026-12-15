-- Car Connect schema (MySQL, utf8mb4, InnoDB). Safe to re-run: uses IF NOT EXISTS.

CREATE TABLE IF NOT EXISTS users (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  full_name     VARCHAR(120) NOT NULL,
  email         VARCHAR(190) NOT NULL UNIQUE,
  phone         VARCHAR(30)  NOT NULL DEFAULT '',
  profile_photo VARCHAR(255) NULL,
  password_hash VARCHAR(255) NOT NULL,
  role          ENUM('renter','owner','admin') NOT NULL DEFAULT 'renter',
  status        ENUM('pending','active','suspended') NOT NULL DEFAULT 'active',
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS owner_profiles (
  user_id         INT UNSIGNED PRIMARY KEY,
  id_type         ENUM('national_id','passport') NULL DEFAULT NULL,
  national_id     VARCHAR(40)  NOT NULL DEFAULT '',
  license_no      VARCHAR(40)  NOT NULL DEFAULT '',
  id_document     VARCHAR(255) NULL,               -- KYC: front of ID / passport photo page (private file name)
  id_document_back VARCHAR(255) NULL,              -- KYC: back of national ID (private file name)
  selfie_document VARCHAR(255) NULL,               -- KYC: selfie holding the ID (private file name)
  date_of_birth   DATE NULL,
  district        VARCHAR(40)  NOT NULL DEFAULT '',
  address         VARCHAR(190) NOT NULL DEFAULT '',
  kyc_submitted_at DATETIME NULL,
  review_note     VARCHAR(255) NOT NULL DEFAULT '', -- admin's reason when KYC is rejected
  approval_status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  reviewed_by     INT UNSIGNED NULL,
  reviewed_at     DATETIME NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS categories (
  id    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name  VARCHAR(60) NOT NULL,
  slug  VARCHAR(60) NOT NULL UNIQUE,
  icon  VARCHAR(10) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS cars (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  owner_id      INT UNSIGNED NOT NULL,
  category_id   INT UNSIGNED NOT NULL,
  brand         VARCHAR(60)  NOT NULL,
  model         VARCHAR(80)  NOT NULL,
  year          SMALLINT UNSIGNED NOT NULL,
  plate_no      VARCHAR(20)  NOT NULL UNIQUE,
  transmission  ENUM('Automatic','Manual') NOT NULL DEFAULT 'Automatic',
  fuel          ENUM('Petrol','Diesel','Hybrid','Electric') NOT NULL DEFAULT 'Petrol',
  seats         TINYINT UNSIGNED NOT NULL DEFAULT 5,
  price_per_day INT UNSIGNED NOT NULL,              -- in RWF
  location      VARCHAR(80)  NOT NULL,
  description   TEXT NULL,
  color         CHAR(7) NOT NULL DEFAULT '#444444', -- used by the placeholder illustration
  exterior_color VARCHAR(30) NOT NULL DEFAULT '',
  mileage_km    INT UNSIGNED NULL,
  doors         TINYINT UNSIGNED NULL,
  engine        VARCHAR(30)  NOT NULL DEFAULT '',  -- e.g. 2.0L
  features      VARCHAR(500) NOT NULL DEFAULT '',  -- comma-separated keys from car_feature_options()
  insurance     ENUM('comprehensive','third_party') NULL,
  pickup_address VARCHAR(190) NOT NULL DEFAULT '',
  min_days      TINYINT UNSIGNED NOT NULL DEFAULT 1,
  status        ENUM('pending','approved','rejected','hidden') NOT NULL DEFAULT 'pending',
  is_available  TINYINT(1) NOT NULL DEFAULT 1,
  is_featured   TINYINT(1) NOT NULL DEFAULT 0,      -- shown in the home page hero (admin choice)
  hero_image    VARCHAR(255) NULL,                  -- transparent PNG cut-out used as the hero background
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_cars_status (status),
  INDEX idx_cars_search (status, category_id, price_per_day),
  FOREIGN KEY (owner_id)    REFERENCES users(id)      ON DELETE CASCADE,
  FOREIGN KEY (category_id) REFERENCES categories(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS car_images (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  car_id     INT UNSIGNED NOT NULL,
  file_path  VARCHAR(255) NOT NULL,
  is_primary TINYINT(1) NOT NULL DEFAULT 0,
  FOREIGN KEY (car_id) REFERENCES cars(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS bookings (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  car_id      INT UNSIGNED NOT NULL,
  renter_id   INT UNSIGNED NOT NULL,
  start_date  DATE NOT NULL,
  end_date    DATE NOT NULL,
  days        SMALLINT UNSIGNED NOT NULL,
  total_price INT UNSIGNED NOT NULL,                -- RWF
  commission  INT UNSIGNED NOT NULL DEFAULT 0,      -- RWF kept by the platform
  note        VARCHAR(255) NOT NULL DEFAULT '',
  status      ENUM('pending','accepted','rejected','paid','active','return_requested','completed','cancelled') NOT NULL DEFAULT 'pending',
  picked_up_at        DATETIME NULL,                -- renter confirmed the car was received / owner handed it over
  return_requested_at DATETIME NULL,                -- renter reported the car as returned
  returned_at         DATETIME NULL,                -- owner confirmed the car is back
  return_note         VARCHAR(500) NOT NULL DEFAULT '',
  return_issue        TINYINT(1) NOT NULL DEFAULT 0, -- renter reported a problem with the car
  owner_return_note   VARCHAR(500) NOT NULL DEFAULT '',
  cancelled_by        ENUM('renter','owner','admin') NULL,
  cancel_reason       VARCHAR(255) NOT NULL DEFAULT '',
  refund_amount       INT UNSIGNED NOT NULL DEFAULT 0, -- RWF returned to the renter
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_bookings_car_dates (car_id, start_date, end_date),
  FOREIGN KEY (car_id)    REFERENCES cars(id)  ON DELETE CASCADE,
  FOREIGN KEY (renter_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS payments (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  booking_id INT UNSIGNED NOT NULL,
  amount     INT UNSIGNED NOT NULL,
  method     VARCHAR(30) NOT NULL DEFAULT '',
  reference  VARCHAR(80) NOT NULL DEFAULT '',
  status     ENUM('pending','paid','failed','refunded') NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS reviews (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  booking_id INT UNSIGNED NOT NULL UNIQUE,
  rating     TINYINT UNSIGNED NOT NULL,
  comment    VARCHAR(500) NOT NULL DEFAULT '',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS contact_messages (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id    INT UNSIGNED NULL,
  name       VARCHAR(120) NOT NULL,
  email      VARCHAR(190) NOT NULL,
  subject    VARCHAR(150) NOT NULL,
  message    TEXT NOT NULL,
  is_read    TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS notifications (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id    INT UNSIGNED NOT NULL,
  type       VARCHAR(30)  NOT NULL,               -- picks the icon: booking, payment, pickup, return, cancel, review, account, car, issue, message
  title      VARCHAR(150) NOT NULL,
  body       VARCHAR(300) NOT NULL DEFAULT '',
  link       VARCHAR(255) NOT NULL DEFAULT '',    -- app-relative path opened from the notification
  is_read    TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_notifications_user (user_id, is_read, created_at),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
