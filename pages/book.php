<?php
declare(strict_types=1);

require_once __DIR__ . '/../include/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('pages/cars.php');
}

$carId = (int) ($_POST['car_id'] ?? 0);
$back  = 'pages/car_details.php?id=' . $carId;

// Guests are sent to log in first, then back to the car.
$user = current_user();
if ($user === null) {
    flash_set('info', 'Please log in to request a booking.');
    redirect('pages/login.php?next=' . urlencode($back));
}
if ($user['role'] === 'admin') {
    flash_set('info', 'Admin accounts cannot book cars.');
    redirect($back);
}
if (($_POST['agree'] ?? '') !== '1') {
    flash_set('error', 'Please accept the rental terms and the cancellation & return policy.');
    redirect($back);
}
if (!csrf_check()) {
    flash_set('error', 'Your session expired. Please try again.');
    redirect($back);
}

$start = (string) ($_POST['start_date'] ?? '');
$end   = (string) ($_POST['end_date'] ?? '');
$note  = mb_substr(trim((string) ($_POST['note'] ?? '')), 0, 200);
$today = date('Y-m-d');

if (!valid_date($start) || !valid_date($end) || $start < $today || $end < $start) {
    flash_set('error', 'Choose valid dates; return can be on the pick-up date.');
    redirect($back);
}
$returnExclusive = booking_end_exclusive($start, $end);

mysqli_begin_transaction($conn);
try {
    // Lock the car row so two renters cannot book the same dates at the same time.
    $car = db_one("SELECT id, owner_id, brand, model, price_per_day, min_days FROM cars WHERE id = ? AND status = 'approved' AND is_available = 1 FOR UPDATE", 'i', [$carId]);
    if ($car === null) {
        throw new RuntimeException('This car is no longer available.');
    }
    if ((int) $car['owner_id'] === (int) $user['id']) {
        throw new RuntimeException('You cannot book your own car.');
    }
    $clash = db_one(
        "SELECT id FROM bookings WHERE car_id = ? AND status IN (" . BOOKING_BLOCKING_STATUSES . ")
            AND ((start_date < ? AND end_date > ?)
              OR (start_date = end_date AND start_date >= ? AND start_date < ?)) LIMIT 1",
        'issss',
        [$carId, $returnExclusive, $start, $start, $returnExclusive]
    );
    if ($clash) {
        throw new RuntimeException('Sorry, this car is already booked for those dates.');
    }

    // Price is always computed on the server.
    $days  = booking_days($start, $end);
    if ($days < (int) $car['min_days']) {
        throw new RuntimeException('This car must be rented for at least ' . (int) $car['min_days'] . ' days.');
    }
    $total = $days * (int) $car['price_per_day'];
    $fee   = (int) round($total * COMMISSION_RATE);

    $newBookingId = db_exec(
        "INSERT INTO bookings (car_id, renter_id, start_date, end_date, days, total_price, commission, note, status)
         VALUES (?,?,?,?,?,?,?,?,'pending')",
        'iissiiis',
        [$carId, (int) $user['id'], $start, $end, $days, $total, $fee, $note]
    );
    notify(
        (int) $car['owner_id'],
        'booking',
        'New booking request',
        $user['full_name'] . ' wants your ' . $car['brand'] . ' ' . $car['model'] . ' from ' . date('j M', strtotime($start)) . ' to ' . date('j M Y', strtotime($end)) . ' (' . money($total) . ').',
        'owner/booking.php?id=' . $newBookingId
    );
    mysqli_commit($conn);
} catch (RuntimeException $ex) {
    mysqli_rollback($conn);
    flash_set('error', $ex->getMessage());
    redirect($back);
} catch (Throwable $ex) {
    mysqli_rollback($conn);
    error_log($ex->getMessage());
    flash_set('error', 'Something went wrong. Please try again.');
    redirect($back);
}

flash_set('success', 'Booking request sent! The owner will confirm it shortly.');
redirect('renter/booking.php?id=' . $newBookingId);
