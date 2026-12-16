<?php
declare(strict_types=1);

/*
 * CLI installer:  php database/install.php            (create tables, load demo data if empty)
 *                 php database/install.php --reset    (DROP all tables first - demo/dev only!)
 * Creates the tables (safe to re-run) and, only if the users table is empty,
 * loads demo data. Demo accounts all use the password in $demoPassword below
 * (local development only -- remove the demo users before going live).
 */
if (PHP_SAPI !== 'cli') {
    exit('Run this from the command line.');
}

require_once __DIR__ . '/../include/db_connection.php';

$demoPassword = 'Password@123';

if (in_array('--reset', $argv, true)) {
    mysqli_query($conn, 'SET FOREIGN_KEY_CHECKS = 0');
    foreach (['notifications', 'contact_messages', 'reviews', 'payments', 'bookings', 'car_images', 'cars', 'categories', 'owner_profiles', 'users'] as $t) {
        mysqli_query($conn, "DROP TABLE IF EXISTS $t");
    }
    mysqli_query($conn, 'SET FOREIGN_KEY_CHECKS = 1');
    echo "All tables dropped.\n";
}

// ---- 1. schema -------------------------------------------------------------
mysqli_multi_query($conn, (string) file_get_contents(__DIR__ . '/schema.sql'));
do {
    if ($res = mysqli_store_result($conn)) {
        mysqli_free_result($res);
    }
} while (mysqli_more_results($conn) && mysqli_next_result($conn));
foreach ([
    ['users', 'profile_photo', "VARCHAR(255) NULL AFTER phone"],
    ['owner_profiles', 'id_type', "ENUM('national_id','passport') NULL DEFAULT NULL AFTER user_id"],
    ['cars', 'is_available', "TINYINT(1) NOT NULL DEFAULT 1 AFTER status"],
    ['bookings', 'picked_up_at', "DATETIME NULL AFTER status"],
    ['bookings', 'return_requested_at', "DATETIME NULL AFTER picked_up_at"],
    ['bookings', 'returned_at', "DATETIME NULL AFTER return_requested_at"],
    ['bookings', 'return_note', "VARCHAR(500) NOT NULL DEFAULT '' AFTER returned_at"],
    ['bookings', 'return_issue', "TINYINT(1) NOT NULL DEFAULT 0 AFTER return_note"],
    ['bookings', 'owner_return_note', "VARCHAR(500) NOT NULL DEFAULT '' AFTER return_issue"],
    ['bookings', 'cancelled_by', "ENUM('renter','owner','admin') NULL AFTER owner_return_note"],
    ['bookings', 'cancel_reason', "VARCHAR(255) NOT NULL DEFAULT '' AFTER cancelled_by"],
    ['bookings', 'refund_amount', "INT UNSIGNED NOT NULL DEFAULT 0 AFTER cancel_reason"],
    ['cars', 'exterior_color', "VARCHAR(30) NOT NULL DEFAULT '' AFTER color"],
    ['cars', 'mileage_km', "INT UNSIGNED NULL AFTER exterior_color"],
    ['cars', 'doors', "TINYINT UNSIGNED NULL AFTER mileage_km"],
    ['cars', 'engine', "VARCHAR(30) NOT NULL DEFAULT '' AFTER doors"],
    ['cars', 'features', "VARCHAR(500) NOT NULL DEFAULT '' AFTER engine"],
    ['cars', 'insurance', "ENUM('comprehensive','third_party') NULL AFTER features"],
    ['cars', 'pickup_address', "VARCHAR(190) NOT NULL DEFAULT '' AFTER insurance"],
    ['cars', 'min_days', "TINYINT UNSIGNED NOT NULL DEFAULT 1 AFTER pickup_address"],
    ['owner_profiles', 'id_document_back', "VARCHAR(255) NULL AFTER id_document"],
    ['owner_profiles', 'selfie_document', "VARCHAR(255) NULL AFTER id_document_back"],
    ['owner_profiles', 'date_of_birth', "DATE NULL AFTER selfie_document"],
    ['owner_profiles', 'district', "VARCHAR(40) NOT NULL DEFAULT '' AFTER date_of_birth"],
    ['owner_profiles', 'kyc_submitted_at', "DATETIME NULL AFTER address"],
    ['owner_profiles', 'review_note', "VARCHAR(255) NOT NULL DEFAULT '' AFTER kyc_submitted_at"],
] as [$table, $column, $definition]) {
    $result = mysqli_query($conn, "SHOW COLUMNS FROM `$table` LIKE '$column'");
    if (mysqli_num_rows($result) === 0) {
        mysqli_query($conn, "ALTER TABLE `$table` ADD COLUMN `$column` $definition");
    }
    mysqli_free_result($result);
}
// Older databases: allow the 'return_requested' booking status.
mysqli_query($conn, "ALTER TABLE bookings MODIFY status ENUM('pending','accepted','rejected','paid','active','return_requested','completed','cancelled') NOT NULL DEFAULT 'pending'");
echo "Schema ready.\n";

// ---- 2. demo data (only on an empty database) -----------------------------
$row = mysqli_fetch_row(mysqli_query($conn, 'SELECT COUNT(*) FROM users'));
if ((int) $row[0] > 0) {
    echo "Users already exist - demo data skipped.\n";
    exit;
}

$hash = password_hash($demoPassword, PASSWORD_DEFAULT);

function add_user(mysqli $conn, string $name, string $email, string $phone, string $hash, string $role, string $status): int
{
    $stmt = mysqli_prepare($conn, 'INSERT INTO users (full_name,email,phone,password_hash,role,status) VALUES (?,?,?,?,?,?)');
    mysqli_stmt_bind_param($stmt, 'ssssss', $name, $email, $phone, $hash, $role, $status);
    mysqli_stmt_execute($stmt);
    return (int) mysqli_insert_id($conn);
}

add_user($conn, 'System Admin',   'admin@carconnect.rw',  '+250788000001', $hash, 'admin',  'active');
$owner1 = add_user($conn, 'Eric Mugisha',   'eric@carconnect.rw',   '+250788000002', $hash, 'owner',  'active');
$owner2 = add_user($conn, 'Diane Ingabire', 'diane@carconnect.rw',  '+250788000003', $hash, 'owner',  'active');
$owner3 = add_user($conn, 'Aline Uwase',    'aline@carconnect.rw',  '+250788000004', $hash, 'owner',  'pending');
$renter1 = add_user($conn, 'Jean Claude Niyonzima', 'jean@carconnect.rw',  '+250788000005', $hash, 'renter', 'active');
$renter2 = add_user($conn, 'Grace Mukamana',        'grace@carconnect.rw', '+250788000006', $hash, 'renter', 'active');

// Demo KYC photos: sample cards from database/seed/kyc/ copied into the private document folder
// (the same folder owner/_helpers.php uses: <parent of the project>/car_connect_private/owner_ids).
$kycDirectory = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'car_connect_private' . DIRECTORY_SEPARATOR . 'owner_ids';
if (!is_dir($kycDirectory) && !mkdir($kycDirectory, 0700, true) && !is_dir($kycDirectory)) {
    echo "Warning: could not create $kycDirectory - demo owners will have no KYC photos.\n";
}
$seedKyc = static function (string $sample) use ($kycDirectory): ?string {
    $source = __DIR__ . '/seed/kyc/' . $sample;
    $name = bin2hex(random_bytes(16)) . '.jpg';
    return is_file($source) && is_dir($kycDirectory) && copy($source, $kycDirectory . DIRECTORY_SEPARATOR . $name) ? $name : null;
};
foreach ([$owner1, $owner2, $owner3] as $oid) {
    $status = $oid === $owner3 ? 'pending' : 'approved';
    $nationalId = '11990800' . str_pad((string) $oid, 8, '0', STR_PAD_LEFT);
    $front = $seedKyc('id-front.jpg');
    $back = $seedKyc('id-back.jpg');
    $selfie = $seedKyc('selfie.jpg');
    $stmt = mysqli_prepare($conn,
        "INSERT INTO owner_profiles (user_id, approval_status, id_type, national_id, id_document, id_document_back, selfie_document,
                                     date_of_birth, district, address, kyc_submitted_at)
         VALUES (?, ?, 'national_id', ?, ?, ?, ?, '1990-05-14', 'Gasabo', 'KG 11 Ave, Kimihurura', NOW())");
    mysqli_stmt_bind_param($stmt, 'isssss', $oid, $status, $nationalId, $front, $back, $selfie);
    mysqli_stmt_execute($stmt);
}

$categories = [
    ['SUV', 'suv'], ['Sedan', 'sedan'], ['Hatchback', 'hatchback'], ['Luxury', 'luxury'],
    ['4x4', '4x4'], ['Coupe', 'coupe'], ['Truck', 'truck'],
];
$catId = [];
foreach ($categories as [$name, $slug]) {
    $stmt = mysqli_prepare($conn, 'INSERT INTO categories (name, slug) VALUES (?, ?)');
    mysqli_stmt_bind_param($stmt, 'ss', $name, $slug);
    mysqli_stmt_execute($stmt);
    $catId[$slug] = (int) mysqli_insert_id($conn);
}

// Photos live in assets/images/cars/. The path is stored in car_images.file_path, so the site
// reads every picture from the database (owners will upload to uploads/cars/ in the same way).
// brand, model, year, category, transmission, fuel, seats, price/day (RWF), location, fallback colour, owner, photo, featured
$cars = [
    ['Volkswagen', 'Tiguan Allspace', 2021, 'suv', 'Automatic', 'Petrol', 7, 120000, 'Kigali', '#9aa3ad', $owner1, 'vw-tiguan-allspace', 0],
    ['Toyota', 'Avalon Hybrid', 2014, 'sedan', 'Automatic', 'Hybrid', 5, 60000, 'Kigali', '#f2f2f2', $owner2, 'toyota-avalon-hybrid', 0],
    ['Mercedes-Benz', 'AMG GT 53', 2020, 'coupe', 'Automatic', 'Petrol', 4, 320000, 'Kigali', '#8e1b2b', $owner1, 'mercedes-amg-gt-53', 1],
    ['Audi', 'A6', 2021, 'luxury', 'Automatic', 'Petrol', 5, 170000, 'Kigali', '#e6e6e6', $owner2, 'audi-a6', 0],
    ['Mahindra', 'Thar', 2022, '4x4', 'Manual', 'Diesel', 4, 90000, 'Musanze', '#1a1a1a', $owner1, 'mahindra-thar', 0],
    ['Hyundai', 'Accent', 2019, 'sedan', 'Automatic', 'Petrol', 5, 40000, 'Huye', '#e0e0e0', $owner2, 'hyundai-accent', 0],
    ['BMW', 'X5', 2020, 'luxury', 'Automatic', 'Petrol', 5, 230000, 'Kigali', '#e3c300', $owner1, 'bmw-x5', 0],
    ['Mercedes-Benz', 'G-Class', 2021, '4x4', 'Automatic', 'Petrol', 5, 350000, 'Kigali', '#16161a', $owner2, 'mercedes-g-class', 0],
    ['Honda', 'Brio', 2020, 'hatchback', 'Automatic', 'Petrol', 5, 30000, 'Huye', '#f2f2f2', $owner1, 'honda-brio', 0],
    ['Honda', 'HR-V', 2020, 'suv', 'Automatic', 'Petrol', 5, 75000, 'Kigali', '#f2f2f2', $owner2, 'honda-hr-v', 0],
    ['Hyundai', 'Tucson', 2017, 'suv', 'Automatic', 'Petrol', 5, 85000, 'Musanze', '#2c6fbb', $owner1, 'hyundai-tucson-blue', 0],
    ['Honda', 'Vezel', 2019, 'suv', 'Automatic', 'Hybrid', 5, 80000, 'Rubavu', '#b3202a', $owner2, 'honda-vezel', 0],
    ['Range Rover', 'Evoque', 2020, 'luxury', 'Automatic', 'Petrol', 5, 220000, 'Kigali', '#e87a1e', $owner1, 'range-rover-evoque-orange', 1],
    ['MG', 'HS', 2021, 'suv', 'Automatic', 'Petrol', 5, 70000, 'Rusizi', '#b3202a', $owner2, 'mg-hs', 0],
    ['Range Rover', 'Evoque', 2019, 'luxury', 'Automatic', 'Petrol', 5, 210000, 'Kigali', '#dfe3e8', $owner1, 'range-rover-evoque-white', 0],
    ['Range Rover', 'Sport', 2022, 'luxury', 'Automatic', 'Diesel', 5, 300000, 'Kigali', '#c0262d', $owner2, 'range-rover-sport', 1],
    ['Suzuki', 'Baleno', 2020, 'hatchback', 'Manual', 'Petrol', 5, 35000, 'Kigali', '#1f4fd8', $owner1, 'suzuki-baleno', 0],
    ['Hyundai', 'Tucson', 2018, 'suv', 'Automatic', 'Diesel', 5, 88000, 'Kigali', '#2c7fb8', $owner2, 'hyundai-tucson-2', 0],
    ['Tipper', 'Dump Truck', 2018, 'truck', 'Manual', 'Diesel', 3, 250000, 'Kigali', '#e87a1e', $owner1, 'tipper-dump-truck', 0],
    ['Toyota', 'Land Cruiser 300', 2022, '4x4', 'Automatic', 'Diesel', 7, 280000, 'Kigali', '#16161a', $owner2, 'toyota-land-cruiser-300', 0],
    ['Mercedes-Benz', 'GLC Coupe', 2020, 'coupe', 'Automatic', 'Petrol', 5, 200000, 'Musanze', '#f0b400', $owner1, 'mercedes-glc-coupe', 1],
];
$desc = 'Clean, well maintained and fully insured. Perfect for city trips, business travel and weekend getaways across Rwanda. Fuel is paid by the renter; the car is handed over with a full service record.';

$carIds = [];
$i = 100;
foreach ($cars as [$brand, $model, $year, $cat, $trans, $fuel, $seats, $price, $loc, $color, $oid, $photo, $featured]) {
    $plate = 'RAH ' . (++$i) . chr(65 + $i % 26);
    // A car is featured in the hero when a transparent PNG named after its photo exists in assets/images/hero/
    $featured = is_file(__DIR__ . '/../assets/images/hero/' . $photo . '.png') ? 1 : 0;
    $hero = $featured ? 'assets/images/hero/' . $photo . '.png' : null;
    $cid = $catId[$cat];
    $stmt = mysqli_prepare($conn,
        "INSERT INTO cars (owner_id,category_id,brand,model,year,plate_no,transmission,fuel,seats,price_per_day,location,description,color,status,is_featured,hero_image)
         VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,'approved',?,?)");
    mysqli_stmt_bind_param($stmt, 'iississsiisssis',
        $oid, $cid, $brand, $model, $year, $plate, $trans, $fuel, $seats, $price, $loc, $desc, $color, $featured, $hero);
    mysqli_stmt_execute($stmt);
    $newId = (int) mysqli_insert_id($conn);
    $carIds[] = $newId;

    $path = 'assets/images/cars/' . $photo . '.jpg';
    $stmt = mysqli_prepare($conn, 'INSERT INTO car_images (car_id, file_path, is_primary) VALUES (?, ?, 1)');
    mysqli_stmt_bind_param($stmt, 'is', $newId, $path);
    mysqli_stmt_execute($stmt);
}

// realistic details for the demo fleet
$demoFeatures = ['air_conditioning,bluetooth,usb_charging,reverse_camera', 'air_conditioning,bluetooth,gps,cruise_control,keyless_entry',
                 'air_conditioning,usb_charging,parking_sensors', 'air_conditioning,bluetooth,gps,reverse_camera,leather_seats,sunroof,cruise_control'];
$demoColours = ['White', 'Silver', 'Black', 'Grey', 'Blue', 'Red'];
foreach ($carIds as $idx => $cid) {
    $features = $demoFeatures[$idx % 4] . ((string) $cars[$idx][3] === '4x4' ? ',four_wheel_drive' : '');
    $colour = $demoColours[$idx % 6];
    $mileage = 18000 + $idx * 7350;
    $doors = (int) $cars[$idx][6] <= 4 ? 2 : 4;
    $engine = ['1.5L', '2.0L', '2.5L', '3.0L'][$idx % 4];
    $insurance = $idx % 3 === 0 ? 'third_party' : 'comprehensive';
    $pickup = (string) $cars[$idx][8] . ' city centre (exact spot shared after payment)';
    $stmt = mysqli_prepare($conn, 'UPDATE cars SET features = ?, exterior_color = ?, mileage_km = ?, doors = ?, engine = ?, insurance = ?, pickup_address = ? WHERE id = ?');
    mysqli_stmt_bind_param($stmt, 'ssiisssi', $features, $colour, $mileage, $doors, $engine, $insurance, $pickup, $cid);
    mysqli_stmt_execute($stmt);
}

// one pending car from the pending owner (should stay hidden from the public site)
$stmt = mysqli_prepare($conn,
    "INSERT INTO cars (owner_id,category_id,brand,model,year,plate_no,price_per_day,location,color,status)
     VALUES (?,?,'Toyota','Premio',2017,'RAG 999Z',40000,'Kigali','#777777','pending')");
mysqli_stmt_bind_param($stmt, 'ii', $owner3, $catId['sedan']);
mysqli_stmt_execute($stmt);
// completed bookings + reviews so ratings show up
$comments = [
    5 => ['Excellent car and very friendly owner. Pickup was quick.', 'Spotless and smooth to drive. Will rent again!'],
    4 => ['Good car, returned on time with no issues.', 'Comfortable ride, fair price.'],
];
$n = 0;
foreach ($carIds as $idx => $cid) {
    foreach ([$renter1, $renter2] as $k => $rid) {
        if (($idx + $k) % 3 === 2) {
            continue; // leave a few cars with fewer reviews
        }
        $days = 2 + ($idx + $k) % 4;
        $price = (int) $cars[$idx][7];
        $total = $price * $days;
        $commission = (int) round($total * 0.10);
        $start = date('Y-m-d', strtotime('-' . (30 + $n * 5) . ' days'));
        $end = date('Y-m-d', strtotime($start . " +$days days"));
        $stmt = mysqli_prepare($conn,
            "INSERT INTO bookings (car_id,renter_id,start_date,end_date,days,total_price,commission,status,picked_up_at,return_requested_at,returned_at)
             VALUES (?,?,?,?,?,?,?,'completed',CONCAT(?, ' 10:00:00'),CONCAT(?, ' 17:00:00'),CONCAT(?, ' 18:00:00'))");
        mysqli_stmt_bind_param($stmt, 'iissiiisss', $cid, $rid, $start, $end, $days, $total, $commission, $start, $end, $end);
        mysqli_stmt_execute($stmt);
        $bid = (int) mysqli_insert_id($conn);
        $reference = 'DEMO-SEED-' . $bid;
        $paidAt = $start . ' 09:00:00';
        $stmt = mysqli_prepare($conn,
            "INSERT INTO payments (booking_id, amount, method, reference, status, created_at) VALUES (?, ?, 'demo', ?, 'paid', ?)");
        mysqli_stmt_bind_param($stmt, 'iiss', $bid, $total, $reference, $paidAt);
        mysqli_stmt_execute($stmt);
        $rating = (($idx + $k) % 4 === 0) ? 4 : 5;
        $comment = $comments[$rating][$n % 2];
        $stmt = mysqli_prepare($conn, 'INSERT INTO reviews (booking_id, rating, comment) VALUES (?,?,?)');
        mysqli_stmt_bind_param($stmt, 'iis', $bid, $rating, $comment);
        mysqli_stmt_execute($stmt);
        $n++;
    }
}

// A few demo notifications so the bell has something to show after a fresh install.
$adminId = (int) mysqli_fetch_row(mysqli_query($conn, "SELECT id FROM users WHERE role = 'admin' LIMIT 1"))[0];
$demoNotifications = [
    [$renter1, 'account', 'Welcome to Car Connect', 'Find a car, send a request and pay once the owner approves.', 'pages/cars.php', 3000, 1],
    [$renter1, 'review', 'Thanks for your review', 'Your rating helps other renters choose the right car.', 'renter/bookings.php', 900, 1],
    [$renter1, 'booking', 'New cars near you', 'Several SUVs were added in Kigali this week.', 'pages/cars.php?category=suv', 40, 0],
    [$owner1, 'account', 'Your owner account is verified', 'Your identity check passed. Your cars can now be published and you can accept bookings.', 'owner/dashboard.php', 4000, 1],
    [$owner1, 'review', 'New 5-star review', 'A renter rated your Volkswagen Tiguan Allspace 5 stars.', 'owner/vehicles.php', 120, 0],
    [$owner1, 'payment', 'Payout summary ready', 'Your earnings for last month are available.', 'owner/earnings.php', 30, 0],
    [$owner3, 'account', 'Identity check submitted', 'We are reviewing your ID, usually within one business day.', 'owner/profile.php', 200, 0],
    [$adminId, 'account', 'New owner awaiting KYC review', 'Aline Uwase (aline@carconnect.rw) submitted identity details.', 'admin/owner.php?id=' . $owner3, 200, 0],
];
foreach ($demoNotifications as [$uid, $type, $title, $body, $link, $minutesAgo, $read]) {
    $stmt = mysqli_prepare($conn,
        'INSERT INTO notifications (user_id, type, title, body, link, is_read, created_at) VALUES (?,?,?,?,?,?, NOW() - INTERVAL ? MINUTE)');
    mysqli_stmt_bind_param($stmt, 'issssii', $uid, $type, $title, $body, $link, $read, $minutesAgo);
    mysqli_stmt_execute($stmt);
}

echo "Demo data loaded: 6 users, " . count($categories) . " categories, " . count($cars) . " cars, $n reviews.\n";
echo "Demo logins: admin@carconnect.rw / eric@carconnect.rw / jean@carconnect.rw (password is \$demoPassword in database/install.php)\n";
