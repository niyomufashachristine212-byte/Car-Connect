<?php
declare(strict_types=1);

require_once __DIR__ . '/../include/functions.php';

$user = require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('renter/bookings.php');
}

$bookingId = (int) ($_POST['booking_id'] ?? 0);
$action = (string) ($_POST['action'] ?? '');
$back = 'renter/booking.php?id=' . $bookingId;

if (!csrf_check()) {
    flash_set('error', 'Your session expired. Please try again.');
    redirect($back);
}
if ($bookingId < 1 || !in_array($action, ['cancel', 'received', 'return', 'review'], true)) {
    flash_set('error', 'Choose a valid booking action.');
    redirect('renter/bookings.php');
}

$message = '';
mysqli_begin_transaction($conn);
try {
    $booking = db_one(
        'SELECT id, car_id, start_date, end_date, total_price, status FROM bookings WHERE id = ? AND renter_id = ? FOR UPDATE',
        'ii',
        [$bookingId, (int) $user['id']]
    );
    if ($booking === null) {
        throw new RuntimeException('Booking not found.');
    }
    $status = $booking['status'];
    $today = date('Y-m-d');

    switch ($action) {
        case 'cancel':
            if (!in_array($status, ['pending', 'accepted', 'paid'], true)) {
                throw new RuntimeException('This booking can no longer be cancelled online. Please contact support.');
            }
            $reason = trim((string) ($_POST['reason'] ?? ''));
            $refund = renter_cancel_refund($booking, booking_paid_amount($bookingId));
            booking_cancel($booking, 'renter', $reason, $refund);
            $message = $refund > 0
                ? 'Booking cancelled. A refund of ' . money($refund) . ' has been issued (demo).'
                : 'Booking cancelled.';
            break;

        case 'received':
            if ($status !== 'paid') {
                throw new RuntimeException('Only paid bookings can be marked as received.');
            }
            if ($today < $booking['start_date']) {
                throw new RuntimeException('You can confirm pick-up from ' . date('j M Y', strtotime($booking['start_date'])) . '.');
            }
            db_exec("UPDATE bookings SET status = 'active', picked_up_at = NOW() WHERE id = ? AND status = 'paid'", 'i', [$bookingId]);
            $message = 'Pick-up confirmed. Enjoy your trip! Use "Return car" when you hand the car back.';
            break;

        case 'return':
            if ($status !== 'active') {
                throw new RuntimeException('Only a car you have received can be returned.');
            }
            $note = mb_substr(trim((string) ($_POST['return_note'] ?? '')), 0, 500);
            $issue = ($_POST['return_issue'] ?? '') === '1' ? 1 : 0;
            if ($issue === 1 && mb_strlen($note) < 5) {
                throw new RuntimeException('Please describe the problem you are reporting.');
            }
            db_exec(
                "UPDATE bookings SET status = 'return_requested', return_requested_at = NOW(), return_note = ?, return_issue = ?
                  WHERE id = ? AND status = 'active'",
                'sii',
                [$note, $issue, $bookingId]
            );
            $message = 'Return submitted. The owner will check the car and close the rental.';
            break;

        case 'review':
            if ($status !== 'completed') {
                throw new RuntimeException('You can review a car after the rental is completed.');
            }
            $rating = (int) ($_POST['rating'] ?? 0);
            $comment = mb_substr(trim((string) ($_POST['comment'] ?? '')), 0, 500);
            if ($rating < 1 || $rating > 5) {
                throw new RuntimeException('Choose a rating from 1 to 5 stars.');
            }
            if (db_one('SELECT id FROM reviews WHERE booking_id = ?', 'i', [$bookingId])) {
                throw new RuntimeException('You have already reviewed this rental.');
            }
            db_exec('INSERT INTO reviews (booking_id, rating, comment) VALUES (?, ?, ?)', 'iis', [$bookingId, $rating, $comment]);
            $message = 'Thank you for your review!';
            break;
    }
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

flash_set('success', $message);
redirect($back);
