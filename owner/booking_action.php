<?php
declare(strict_types=1);

require_once __DIR__ . '/../include/functions.php';

$user = require_role('owner');
$ownerId = (int) $user['id'];
$back = safe_next((string) ($_POST['back'] ?? ''));
if (!str_starts_with($back, 'owner/')) {
    $back = 'owner/bookings.php';
}
$profile = db_one('SELECT approval_status FROM owner_profiles WHERE user_id = ?', 'i', [$ownerId]);
if ($user['status'] !== 'active' || ($profile['approval_status'] ?? '') !== 'approved') {
    flash_set('error', 'Your owner profile must be approved before you can manage booking requests.');
    redirect($back);
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect($back);
}
if (!csrf_check()) {
    flash_set('error', 'Your session expired. Please try again.');
    redirect($back);
}

$bookingId = (int) ($_POST['booking_id'] ?? 0);
$decision = (string) ($_POST['decision'] ?? '');
if ($bookingId < 1 || !in_array($decision, ['accept', 'reject', 'cancel', 'handover', 'confirm_return'], true)) {
    flash_set('error', 'Choose a valid booking action.');
    redirect($back);
}

$reason = mb_substr(trim((string) ($_POST['reason'] ?? '')), 0, 255);
$messages = [
    'accept' => 'Booking approved. The renter can now pay.',
    'reject' => 'Booking request declined.',
    'cancel' => 'Booking cancelled. Any payment has been refunded to the renter in full (demo).',
    'handover' => 'Hand-over recorded. The rental is now active.',
    'confirm_return' => 'Return confirmed. The rental is complete.',
];

mysqli_begin_transaction($conn);
try {
    $booking = db_one(
        "SELECT b.id, b.car_id, b.start_date, b.end_date, b.status
           FROM bookings b JOIN cars c ON c.id = b.car_id
          WHERE b.id = ? AND c.owner_id = ? FOR UPDATE",
        'ii',
        [$bookingId, $ownerId]
    );
    if ($booking === null) {
        throw new RuntimeException('Booking not found.');
    }
    $status = $booking['status'];

    if ($decision === 'accept' || $decision === 'reject') {
        if ($status !== 'pending') {
            throw new RuntimeException('This booking request has already been handled.');
        }
        if ($decision === 'accept') {
            $returnExclusive = booking_end_exclusive($booking['start_date'], $booking['end_date']);
            $conflict = db_one(
                "SELECT id FROM bookings
                  WHERE car_id = ? AND id <> ? AND status IN (" . BOOKING_BLOCKING_STATUSES . ")
                    AND ((start_date < ? AND end_date > ?)
                      OR (start_date = end_date AND start_date >= ? AND start_date < ?))
                  LIMIT 1",
                'iissss',
                [(int) $booking['car_id'], $bookingId, $returnExclusive, $booking['start_date'], $booking['start_date'], $returnExclusive]
            );
            if ($conflict) {
                throw new RuntimeException('Another approved booking overlaps these dates.');
            }
        }
        db_exec(
            "UPDATE bookings SET status = ?, cancel_reason = ? WHERE id = ? AND status = 'pending'",
            'ssi',
            [$decision === 'accept' ? 'accepted' : 'rejected', $decision === 'reject' ? $reason : '', $bookingId]
        );
    } elseif ($decision === 'cancel') {
        if (!in_array($status, ['accepted', 'paid'], true)) {
            throw new RuntimeException('Only approved or paid bookings that have not started can be cancelled.');
        }
        if (mb_strlen($reason) < 5) {
            throw new RuntimeException('Tell the renter why you are cancelling (at least 5 characters).');
        }
        booking_cancel($booking, 'owner', $reason, booking_paid_amount($bookingId));
    } elseif ($decision === 'handover') {
        if ($status !== 'paid') {
            throw new RuntimeException('Only paid bookings can be handed over.');
        }
        if (date('Y-m-d') < $booking['start_date']) {
            throw new RuntimeException('Hand-over can be recorded from the pick-up date.');
        }
        db_exec("UPDATE bookings SET status = 'active', picked_up_at = NOW() WHERE id = ? AND status = 'paid'", 'i', [$bookingId]);
    } else { // confirm_return
        if (!in_array($status, ['active', 'return_requested'], true)) {
            throw new RuntimeException('Only a rented car can be marked as returned.');
        }
        $note = mb_substr(trim((string) ($_POST['owner_return_note'] ?? '')), 0, 500);
        db_exec(
            "UPDATE bookings
                SET status = 'completed', returned_at = NOW(), owner_return_note = ?,
                    return_requested_at = COALESCE(return_requested_at, NOW())
              WHERE id = ? AND status IN ('active','return_requested')",
            'si',
            [$note, $bookingId]
        );
    }
    $p = booking_parties($bookingId);
    $renterLink = 'renter/booking.php?id=' . $bookingId;
    $when = date('j M', strtotime($p['start_date'])) . ' – ' . date('j M Y', strtotime($p['end_date']));
    match ($decision) {
        'accept' => notify((int) $p['renter_id'], 'booking', 'Booking approved – pay to confirm', 'The owner approved your ' . $p['car'] . ' for ' . $when . '. Pay now to reserve it.', $renterLink),
        'reject' => notify((int) $p['renter_id'], 'cancel', 'Booking request declined', 'The owner declined your ' . $p['car'] . ' request for ' . $when . ($reason !== '' ? ': "' . $reason . '"' : '.'), $renterLink),
        'cancel' => notify((int) $p['renter_id'], 'cancel', 'Booking cancelled by owner', 'Your ' . $p['car'] . ' booking for ' . $when . ' was cancelled: "' . $reason . '". Any payment is refunded in full.', $renterLink),
        'handover' => notify((int) $p['renter_id'], 'pickup', 'Car handed over', 'The owner recorded the hand-over of ' . $p['car'] . '. Return it by ' . date('j M Y', strtotime($p['end_date'])) . '.', $renterLink),
        'confirm_return' => notify((int) $p['renter_id'], 'return', 'Return confirmed – rental complete', 'The owner confirmed ' . $p['car'] . ' is back. Tell others how it went by leaving a review.', $renterLink),
    };
    if ($decision === 'cancel') {
        notify_admins('cancel', 'Owner cancelled a booking', '#' . $bookingId . ' ' . $p['car'] . ' by ' . $p['owner_name'] . ': ' . $reason, 'admin/booking.php?id=' . $bookingId);
    }
    mysqli_commit($conn);
} catch (RuntimeException $ex) {
    mysqli_rollback($conn);
    flash_set('error', $ex->getMessage());
    redirect($back);
} catch (Throwable $ex) {
    mysqli_rollback($conn);
    error_log($ex->getMessage());
    flash_set('error', 'Something went wrong while updating this booking.');
    redirect($back);
}

flash_set('success', $messages[$decision]);
redirect($back);
