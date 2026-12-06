<?php
declare(strict_types=1);

require_once __DIR__ . '/../include/functions.php';

$user = require_role('owner');
$ownerId = (int) $user['id'];
$profile = db_one('SELECT approval_status FROM owner_profiles WHERE user_id = ?', 'i', [$ownerId]);
if ($user['status'] !== 'active' || ($profile['approval_status'] ?? '') !== 'approved') {
    flash_set('error', 'Your owner profile must be approved before you can manage booking requests.');
    redirect('owner/dashboard.php#requests');
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('owner/dashboard.php#requests');
}
if (!csrf_check()) {
    flash_set('error', 'Your session expired. Please try again.');
    redirect('owner/dashboard.php#requests');
}

$bookingId = (int) ($_POST['booking_id'] ?? 0);
$decision = (string) ($_POST['decision'] ?? '');
if ($bookingId < 1 || !in_array($decision, ['accept', 'reject'], true)) {
    flash_set('error', 'Choose a valid booking request action.');
    redirect('owner/dashboard.php#requests');
}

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
        throw new RuntimeException('Booking request not found.');
    }
    if ($booking['status'] !== 'pending') {
        throw new RuntimeException('This booking request has already been handled.');
    }

    $newStatus = $decision === 'accept' ? 'accepted' : 'rejected';
    if ($decision === 'accept') {
        $returnExclusive = booking_end_exclusive($booking['start_date'], $booking['end_date']);
        $conflict = db_one(
            "SELECT id FROM bookings
              WHERE car_id = ? AND id <> ? AND status IN ('accepted','paid','active')
                AND ((start_date < ? AND end_date > ?)
                  OR (start_date = end_date AND start_date >= ? AND start_date < ?))
              LIMIT 1",
            'iissss',
            [
                (int) $booking['car_id'],
                $bookingId,
                $returnExclusive,
                $booking['start_date'],
                $booking['start_date'],
                $returnExclusive,
            ]
        );
        if ($conflict) {
            throw new RuntimeException('Another approved booking overlaps these dates.');
        }
    }

    $updated = db_exec(
        "UPDATE bookings SET status = ? WHERE id = ? AND status = 'pending'",
        'si',
        [$newStatus, $bookingId]
    );
    if ($updated !== 1) {
        throw new RuntimeException('The booking request could not be updated.');
    }
    mysqli_commit($conn);
} catch (RuntimeException $ex) {
    mysqli_rollback($conn);
    flash_set('error', $ex->getMessage());
    redirect('owner/dashboard.php#requests');
} catch (Throwable $ex) {
    mysqli_rollback($conn);
    error_log($ex->getMessage());
    flash_set('error', 'Something went wrong while updating this booking.');
    redirect('owner/dashboard.php#requests');
}

flash_set('success', $decision === 'accept'
    ? 'Booking approved. The renter can now pay.'
    : 'Booking request declined.');
redirect('owner/dashboard.php#requests');
