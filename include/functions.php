<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db_connection.php';

/* ---------------------------------------------------------------- output */

function e(mixed $v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = ''): string
{
    return APP_URL . '/' . ltrim($path, '/');
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function money(int|float|string $n): string
{
    return APP_CURRENCY . ' ' . number_format((float) $n, 0, '.', ',');
}

/** Only allow redirects to relative paths inside this app. */
function safe_next(string $next): string
{
    $next = ltrim($next, '/');
    if ($next === '' || str_contains($next, '://') || str_contains($next, '//') || str_contains($next, '\\')) {
        return '';
    }
    return preg_match('/^[A-Za-z0-9_\-\/\.\?=&%,]+$/', $next) ? $next : '';
}

/* -------------------------------------------------- database (prepared) */

function db_run(string $sql, string $types = '', array $params = []): mysqli_stmt
{
    global $conn;
    $stmt = mysqli_prepare($conn, $sql);
    if ($params) {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    mysqli_stmt_execute($stmt);
    return $stmt;
}

function db_all(string $sql, string $types = '', array $params = []): array
{
    $stmt = db_run($sql, $types, $params);
    $rows = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
    mysqli_stmt_close($stmt);
    return $rows;
}

function db_one(string $sql, string $types = '', array $params = []): ?array
{
    return db_all($sql, $types, $params)[0] ?? null;
}

/** INSERT/UPDATE/DELETE. Returns the new id for inserts, otherwise affected rows. */
function db_exec(string $sql, string $types = '', array $params = []): int
{
    $stmt = db_run($sql, $types, $params);
    $id = (int) mysqli_stmt_insert_id($stmt);
    $affected = (int) mysqli_stmt_affected_rows($stmt);
    mysqli_stmt_close($stmt);
    return $id > 0 ? $id : $affected;
}

/* ------------------------------------------------------- flash + CSRF */

function flash_set(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function flash_get(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): bool
{
    return isset($_POST['csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], (string) $_POST['csrf']);
}

/* -------------------------------------------------------------- auth */

function current_user(): ?array
{
    static $user = false;
    if ($user === false) {
        $user = null;
        if (!empty($_SESSION['user_id'])) {
            $user = db_one('SELECT id, full_name, email, phone, profile_photo, role, status FROM users WHERE id = ?', 'i', [(int) $_SESSION['user_id']]);
            if ($user === null || $user['status'] === 'suspended') {
                unset($_SESSION['user_id']);
                $user = null;
            }
        }
    }
    return $user;
}

function require_login(): array
{
    $user = current_user();
    if ($user === null) {
        flash_set('info', 'Please log in to continue.');
        redirect('pages/login.php?next=' . urlencode(ltrim((string) ($_SERVER['REQUEST_URI'] ?? ''), '/')));
    }
    return $user;
}

function require_role(string ...$roles): array
{
    $user = require_login();
    if (!in_array($user['role'], $roles, true)) {
        http_response_code(403);
        exit('Forbidden');
    }
    return $user;
}

function dashboard_url(array $user): string
{
    return match ($user['role'] ?? '') {
        'owner' => 'owner/dashboard.php',
        'admin' => 'admin/dashboard.php',
        default => 'renter/bookings.php',
    };
}

function post_auth_url(array $user, string $next = ''): string
{
    $nextPath = parse_url($next, PHP_URL_PATH);
    if (in_array($user['role'] ?? '', ['owner', 'admin'], true)
        && ($next === '' || $nextPath === '' || $nextPath === 'index.php')) {
        return dashboard_url($user);
    }

    return $next !== '' ? $next : dashboard_url($user);
}

/* ------------------------------------------------------------ cars */

function valid_date(string $s): bool
{
    $d = DateTime::createFromFormat('Y-m-d', $s);
    return $d !== false && $d->format('Y-m-d') === $s;
}

function booking_end_exclusive(string $start, string $end): string
{
    return $start === $end
        ? date('Y-m-d', strtotime($end . ' +1 day'))
        : $end;
}

/* -------------------------------------------------------- bookings */

/** Statuses that block the car for other renters on the booked dates. */
const BOOKING_BLOCKING_STATUSES = "'accepted','paid','active','return_requested'";

/** Number of rental days (a same-day rental counts as one day). */
function booking_days(string $start, string $end): int
{
    $days = (int) (new DateTimeImmutable($start))->diff(new DateTimeImmutable($end))->days;
    return max(1, $days);
}

function booking_status_label(string $status): string
{
    return match ($status) {
        'pending' => 'Awaiting owner',
        'accepted' => 'Approved – pay now',
        'rejected' => 'Declined',
        'paid' => 'Paid – ready for pick-up',
        'active' => 'Car received',
        'return_requested' => 'Return pending check',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
        default => ucfirst($status),
    };
}

function booking_status_badge(string $status): string
{
    return '<span class="status status-label status-' . e($status) . '">' . e(booking_status_label($status)) . '</span>';
}

/** Amount the renter paid for a booking (0 when not paid). */
function booking_paid_amount(int $bookingId): int
{
    $row = db_one("SELECT COALESCE(SUM(amount), 0) AS paid FROM payments WHERE booking_id = ? AND status = 'paid'", 'i', [$bookingId]);
    return (int) ($row['paid'] ?? 0);
}

/**
 * Refund owed when the renter cancels (see pages/returns.php):
 * unpaid bookings cost nothing; paid bookings are refunded in full up to
 * FREE_CANCEL_HOURS before the pick-up date, otherwise LATE_CANCEL_REFUND of the amount.
 */
function renter_cancel_refund(array $booking, int $paid): int
{
    if ($paid <= 0) {
        return 0;
    }
    $hoursLeft = (strtotime($booking['start_date'] . ' 00:00:00') - time()) / 3600;
    return $hoursLeft >= FREE_CANCEL_HOURS ? $paid : (int) round($paid * LATE_CANCEL_REFUND);
}

/**
 * Cancel a booking inside the caller's transaction (the booking row must be locked FOR UPDATE).
 * Records the refund, marks a fully refunded payment as refunded and re-calculates
 * the platform commission on the amount that is kept.
 */
function booking_cancel(array $booking, string $by, string $reason, int $refund): void
{
    $bookingId = (int) $booking['id'];
    $paid = booking_paid_amount($bookingId);
    $refund = max(0, min($refund, $paid));
    $kept = $paid - $refund;
    $commission = (int) round($kept * COMMISSION_RATE);

    $updated = db_exec(
        "UPDATE bookings SET status = 'cancelled', cancelled_by = ?, cancel_reason = ?, refund_amount = ?, commission = ?
          WHERE id = ? AND status = ?",
        'ssiiis',
        [$by, mb_substr($reason, 0, 255), $refund, $commission, $bookingId, $booking['status']]
    );
    if ($updated !== 1) {
        throw new RuntimeException('The booking status changed. Please refresh and try again.');
    }
    if ($paid > 0 && $refund >= $paid) {
        db_exec("UPDATE payments SET status = 'refunded' WHERE booking_id = ? AND status = 'paid'", 'i', [$bookingId]);
    }
}

function get_categories(): array
{
    return db_all(
        "SELECT c.id, c.name, c.slug,
                (SELECT COUNT(*) FROM cars x WHERE x.category_id = c.id AND x.status = 'approved' AND x.is_available = 1) AS total,
                (SELECT i.file_path FROM cars x JOIN car_images i ON i.car_id = x.id
                  WHERE x.category_id = c.id AND x.status = 'approved' AND x.is_available = 1
                  ORDER BY i.is_primary DESC, x.id DESC LIMIT 1) AS image
           FROM categories c ORDER BY c.id"
    );
}

/** Return featured cars with transparent hero cut-outs for the home page carousel. */
function get_hero_cars(int $limit = 5): array
{
    $limit = max(1, min(10, $limit));
    return db_all(
        "SELECT c.id, c.brand, c.model, c.year, c.price_per_day, c.location, c.hero_image
           FROM cars c
          WHERE c.status = 'approved' AND c.is_available = 1 AND c.is_featured = 1 AND c.hero_image IS NOT NULL
          ORDER BY RAND() LIMIT $limit"
    );
}

function get_brands(): array
{
    return array_column(db_all("SELECT DISTINCT brand FROM cars WHERE status = 'approved' AND is_available = 1 ORDER BY brand"), 'brand');
}

function get_locations(): array
{
    return array_column(db_all("SELECT DISTINCT location FROM cars WHERE status = 'approved' AND is_available = 1 ORDER BY location"), 'location');
}

/** Read and sanitise the search/filter fields from the query string. */
function filters_from_get(): array
{
    $g = $_GET;
    $f = [];
    foreach (['q', 'category', 'brand', 'location'] as $k) {
        $f[$k] = trim((string) ($g[$k] ?? ''));
    }
    foreach (['pickup', 'return'] as $k) {
        $v = trim((string) ($g[$k] ?? ''));
        $f[$k] = valid_date($v) ? $v : '';
    }
    $t = (string) ($g['transmission'] ?? '');
    $f['transmission'] = in_array($t, ['Automatic', 'Manual'], true) ? $t : '';
    $fu = (string) ($g['fuel'] ?? '');
    $f['fuel'] = in_array($fu, ['Petrol', 'Diesel', 'Hybrid', 'Electric'], true) ? $fu : '';
    $f['min'] = max(0, (int) ($g['min'] ?? 0));
    $f['max'] = max(0, (int) ($g['max'] ?? 0));
    $f['seats'] = max(0, (int) ($g['seats'] ?? 0));
    $s = (string) ($g['sort'] ?? '');
    $f['sort'] = in_array($s, ['price_asc', 'price_desc', 'rating', 'newest'], true) ? $s : 'newest';
    return $f;
}

function active_filter_count(array $f): int
{
    $n = 0;
    foreach (['category', 'brand', 'location', 'transmission', 'fuel'] as $k) {
        $n += $f[$k] !== '' ? 1 : 0;
    }
    $n += ($f['min'] > 0 || $f['max'] > 0) ? 1 : 0;
    $n += $f['seats'] > 0 ? 1 : 0;
    $n += ($f['pickup'] !== '' && $f['return'] !== '') ? 1 : 0;
    return $n;
}

function cars_search(array $f, int $limit = 0): array
{
    $where = ["c.status = 'approved'", 'c.is_available = 1'];
    $types = '';
    $p = [];

    if ($f['q'] !== '') {
        $like = '%' . $f['q'] . '%';
        $where[] = "(c.brand LIKE ? OR c.model LIKE ? OR CONCAT(c.brand, ' ', c.model) LIKE ? OR c.location LIKE ? OR cat.name LIKE ?)";
        $types .= 'sssss';
        array_push($p, $like, $like, $like, $like, $like);
    }
    if ($f['category'] !== '') { $where[] = 'cat.slug = ?';       $types .= 's'; $p[] = $f['category']; }
    if ($f['brand'] !== '')    { $where[] = 'c.brand = ?';        $types .= 's'; $p[] = $f['brand']; }
    if ($f['location'] !== '') { $where[] = 'c.location = ?';     $types .= 's'; $p[] = $f['location']; }
    if ($f['transmission'] !== '') { $where[] = 'c.transmission = ?'; $types .= 's'; $p[] = $f['transmission']; }
    if ($f['fuel'] !== '')     { $where[] = 'c.fuel = ?';         $types .= 's'; $p[] = $f['fuel']; }
    if ($f['min'] > 0)         { $where[] = 'c.price_per_day >= ?'; $types .= 'i'; $p[] = $f['min']; }
    if ($f['max'] > 0)         { $where[] = 'c.price_per_day <= ?'; $types .= 'i'; $p[] = $f['max']; }
    if ($f['seats'] > 0)       { $where[] = 'c.seats >= ?';       $types .= 'i'; $p[] = $f['seats']; }

    if ($f['pickup'] !== '' && $f['return'] !== '' && $f['pickup'] <= $f['return']) {
        // hide cars with an accepted/paid/active booking that overlaps the requested dates
        $returnExclusive = booking_end_exclusive($f['pickup'], $f['return']);
        $where[] = "NOT EXISTS (SELECT 1 FROM bookings b WHERE b.car_id = c.id
                     AND b.status IN (" . BOOKING_BLOCKING_STATUSES . ")
                     AND ((b.start_date < ? AND b.end_date > ?)
                       OR (b.start_date = b.end_date AND b.start_date >= ? AND b.start_date < ?)))";
        $types .= 'ssss';
        array_push($p, $returnExclusive, $f['pickup'], $f['pickup'], $returnExclusive);
    }

    $order = match ($f['sort']) {
        'price_asc'  => 'c.price_per_day ASC',
        'price_desc' => 'c.price_per_day DESC',
        'rating'     => 'rating DESC, reviews DESC',
        default      => 'c.id DESC',
    };

    $sql = "SELECT c.*, cat.name AS category, cat.slug AS category_slug,
                   (SELECT ROUND(AVG(r.rating), 1) FROM reviews r JOIN bookings b ON b.id = r.booking_id WHERE b.car_id = c.id) AS rating,
                   (SELECT COUNT(*) FROM reviews r JOIN bookings b ON b.id = r.booking_id WHERE b.car_id = c.id) AS reviews,
                   (SELECT file_path FROM car_images i WHERE i.car_id = c.id ORDER BY i.is_primary DESC, i.id LIMIT 1) AS image
              FROM cars c JOIN categories cat ON cat.id = c.category_id
             WHERE " . implode(' AND ', $where) . " ORDER BY $order";
    if ($limit > 0) {
        $sql .= ' LIMIT ' . $limit;
    }
    return db_all($sql, $types, $p);
}

function car_find(int $id): ?array
{
    return db_one(
        "SELECT c.*, cat.name AS category, cat.slug AS category_slug, u.full_name AS owner_name,
                (SELECT ROUND(AVG(r.rating), 1) FROM reviews r JOIN bookings b ON b.id = r.booking_id WHERE b.car_id = c.id) AS rating,
                (SELECT COUNT(*) FROM reviews r JOIN bookings b ON b.id = r.booking_id WHERE b.car_id = c.id) AS reviews,
                (SELECT file_path FROM car_images i WHERE i.car_id = c.id ORDER BY i.is_primary DESC, i.id LIMIT 1) AS image
           FROM cars c
           JOIN categories cat ON cat.id = c.category_id
           JOIN users u ON u.id = c.owner_id
          WHERE c.id = ? AND c.status = 'approved' AND c.is_available = 1",
        'i',
        [$id]
    );
}

/* ------------------------------------------------------------- icons */

/**
 * Inline a Heroicons (MIT, v2.1.5) SVG from assets/icons/{outline|solid}/<name>.svg.
 * Icons inherit the text colour (currentColor) and are sized with CSS (.icon).
 */
function icon(string $name, string $class = '', bool $solid = false): string
{
    static $cache = [];
    $style = $solid ? 'solid' : 'outline';
    $key = $style . '/' . $name;
    if (!isset($cache[$key])) {
        $file = __DIR__ . '/../assets/icons/' . $key . '.svg';
        $cache[$key] = (preg_match('/^[a-z0-9-]+$/', $name) && is_file($file)) ? trim((string) file_get_contents($file)) : '';
    }
    return str_replace('<svg ', '<svg class="icon ' . e($class) . '" ', $cache[$key]);
}

/* --------------------------------------------------------- car imagery */

function car_image(array $car, string $class = ''): string
{
    if (!empty($car['image'])) {
        return '<img class="car-photo ' . e($class) . '" src="' . e(url($car['image'])) . '" alt="' . e($car['brand'] . ' ' . $car['model']) . '" loading="lazy">';
    }
    // No photo uploaded yet: neutral placeholder (not an illustration).
    return '<div class="car-photo car-nophoto ' . e($class) . '">' . icon('photo') . '<span>Photo coming soon</span></div>';
}

function rating_badge(?string $rating, int $count): string
{
    if ($rating === null || $count === 0) {
        return '<span class="rating rating-new">New</span>';
    }
    return '<span class="rating"><span class="star">' . icon('star', '', true) . '</span> ' . e($rating) . ' <small>(' . $count . ')</small></span>';
}

/** One vehicle card (used on the home page, listing and related cars). */
function car_card(array $c): string
{
    ob_start(); ?>
    <article class="car-card">
        <div class="car-card-top">
            <span class="chip chip-loc"><?= icon('map-pin', '', true) ?> <?= e($c['location']) ?></span>
            <?= rating_badge($c['rating'] ?? null, (int) ($c['reviews'] ?? 0)) ?>
            <button type="button" class="fav" data-fav="<?= (int) $c['id'] ?>" aria-label="Save to favourites"><?= icon('heart', '', true) ?></button>
        </div>
        <a class="car-card-img" href="<?= e(url('pages/car_details.php?id=' . (int) $c['id'])) ?>">
            <?= car_image($c) ?>
        </a>
        <div class="car-card-body">
            <div>
                <h3><a href="<?= e(url('pages/car_details.php?id=' . (int) $c['id'])) ?>"><?= e($c['brand'] . ' ' . $c['model']) ?></a></h3>
                <p class="specs"><?= e($c['year']) ?> · <?= e($c['transmission']) ?> · <?= e($c['fuel']) ?> · <?= (int) $c['seats'] ?> seats</p>
            </div>
            <div class="price"><strong><?= e(money($c['price_per_day'])) ?></strong><small>/ day</small></div>
        </div>
        <a class="btn btn-accent btn-block car-card-rent" href="<?= e(url('pages/car_details.php?id=' . (int) $c['id'])) ?>">Rent this car</a>
    </article>
    <?php
    return (string) ob_get_clean();
}

/* ------------------------------------------------- booking timeline */

/** Visual progress of a booking through request, payment, pick-up and return. */
function booking_timeline(array $b): string
{
    $order = ['pending', 'accepted', 'paid', 'active', 'return_requested', 'completed'];
    $steps = [
        'pending' => ['Requested', $b['created_at'] ?? null],
        'accepted' => ['Approved by owner', null],
        'paid' => ['Paid', null],
        'active' => ['Car received', $b['picked_up_at'] ?? null],
        'return_requested' => ['Car returned', $b['return_requested_at'] ?? null],
        'completed' => ['Return confirmed', $b['returned_at'] ?? null],
    ];
    $reached = array_search($b['status'], $order, true);
    $html = '<ol class="timeline">';
    foreach ($steps as $key => [$label, $at]) {
        $index = array_search($key, $order, true);
        $state = $reached !== false && $index <= $reached ? 'done' : 'todo';
        if ($reached !== false && $index === $reached && $b['status'] !== 'completed') {
            $state = 'current';
        }
        $html .= '<li class="tl-' . $state . '"><b>' . e($label) . '</b>'
            . ($at ? '<small>' . e(date('j M Y, H:i', strtotime((string) $at))) . '</small>' : '') . '</li>';
    }
    if (in_array($b['status'], ['rejected', 'cancelled'], true)) {
        $who = $b['status'] === 'rejected' ? 'owner' : (string) ($b['cancelled_by'] ?? '');
        $html .= '<li class="tl-stop"><b>' . e(booking_status_label($b['status'])) . ($who !== '' ? ' by ' . e($who) : '') . '</b>'
            . (!empty($b['cancel_reason']) ? '<small>' . e($b['cancel_reason']) . '</small>' : '') . '</li>';
    }
    return $html . '</ol>';
}

/* ------------------------------------------------------ notifications */

/** Store a notification for one user. $link is an app-relative path (e.g. renter/booking.php?id=5). */
function notify(int $userId, string $type, string $title, string $body = '', string $link = ''): void
{
    if ($userId < 1) {
        return;
    }
    db_exec(
        'INSERT INTO notifications (user_id, type, title, body, link) VALUES (?, ?, ?, ?, ?)',
        'issss',
        [$userId, mb_substr($type, 0, 30), mb_substr($title, 0, 150), mb_substr($body, 0, 300), mb_substr($link, 0, 255)]
    );
}

/** Notify every active administrator. */
function notify_admins(string $type, string $title, string $body = '', string $link = ''): void
{
    foreach (db_all("SELECT id FROM users WHERE role = 'admin' AND status = 'active'") as $admin) {
        notify((int) $admin['id'], $type, $title, $body, $link);
    }
}

/** Renter, owner and car names for a booking, used to word notifications. */
function booking_parties(int $bookingId): ?array
{
    return db_one(
        "SELECT b.id, b.renter_id, c.owner_id, CONCAT(c.brand, ' ', c.model) AS car, b.start_date, b.end_date,
                r.full_name AS renter_name, o.full_name AS owner_name
           FROM bookings b JOIN cars c ON c.id = b.car_id
           JOIN users r ON r.id = b.renter_id JOIN users o ON o.id = c.owner_id
          WHERE b.id = ?",
        'i',
        [$bookingId]
    );
}

function notification_icon(string $type): string
{
    return match ($type) {
        'booking' => 'calendar-days',
        'payment', 'refund' => 'banknotes',
        'pickup', 'car' => 'truck',
        'return' => 'key',
        'cancel' => 'x-mark',
        'review' => 'star',
        'account' => 'shield-check',
        'issue' => 'flag',
        'message' => 'envelope',
        default => 'bell',
    };
}

function notifications_unread_count(int $userId): int
{
    $row = db_one('SELECT COUNT(*) AS n FROM notifications WHERE user_id = ? AND is_read = 0', 'i', [$userId]);
    return (int) ($row['n'] ?? 0);
}

function notifications_recent(int $userId, int $limit = 6): array
{
    $limit = max(1, min(50, $limit));
    return db_all("SELECT * FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT $limit", 'i', [$userId]);
}

/** Where a user's notifications page lives (it uses that role's layout). */
function notifications_page_url(array $user): string
{
    return match ($user['role'] ?? '') {
        'owner' => 'owner/notifications.php',
        'admin' => 'admin/notifications.php',
        default => 'renter/notifications.php',
    };
}

function time_ago(string $datetime): string
{
    $seconds = max(0, time() - (int) strtotime($datetime));
    return match (true) {
        $seconds < 60 => 'just now',
        $seconds < 3600 => intdiv($seconds, 60) . ' min ago',
        $seconds < 86400 => intdiv($seconds, 3600) . ' h ago',
        $seconds < 7 * 86400 => intdiv($seconds, 86400) . ' d ago',
        default => date('j M Y', (int) strtotime($datetime)),
    };
}

/* ------------------------------------------------- vehicle details */

function car_feature_options(): array
{
    return [
        'air_conditioning' => 'Air conditioning',
        'bluetooth' => 'Bluetooth / phone connection',
        'usb_charging' => 'USB charging',
        'gps' => 'GPS navigation',
        'reverse_camera' => 'Reverse camera',
        'parking_sensors' => 'Parking sensors',
        'cruise_control' => 'Cruise control',
        'keyless_entry' => 'Keyless entry',
        'leather_seats' => 'Leather seats',
        'sunroof' => 'Sunroof',
        'four_wheel_drive' => '4x4 / all-wheel drive',
        'roof_rack' => 'Roof rack',
        'child_seat' => 'Child seat available',
        'spare_tyre' => 'Spare tyre & tools',
        'first_aid_kit' => 'First-aid kit & fire extinguisher',
    ];
}

/** Labels of a car's stored feature keys. */
function car_feature_labels(string $stored): array
{
    $options = car_feature_options();
    $labels = [];
    foreach (array_filter(explode(',', $stored)) as $key) {
        if (isset($options[$key])) {
            $labels[] = $options[$key];
        }
    }
    return $labels;
}

function insurance_label(?string $insurance): string
{
    return match ($insurance) {
        'comprehensive' => 'Comprehensive insurance',
        'third_party' => 'Third-party insurance',
        default => 'Not specified',
    };
}

/** Rwanda's 30 districts, used for owner KYC addresses. */
function rwanda_districts(): array
{
    return ['Bugesera', 'Burera', 'Gakenke', 'Gasabo', 'Gatsibo', 'Gicumbi', 'Gisagara', 'Huye', 'Kamonyi', 'Karongi',
            'Kayonza', 'Kicukiro', 'Kirehe', 'Muhanga', 'Musanze', 'Ngoma', 'Ngororero', 'Nyabihu', 'Nyagatare', 'Nyamagabe',
            'Nyamasheke', 'Nyanza', 'Nyarugenge', 'Nyaruguru', 'Rubavu', 'Ruhango', 'Rulindo', 'Rusizi', 'Rutsiro', 'Rwamagana'];
}
