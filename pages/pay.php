<?php
declare(strict_types=1);

require_once __DIR__ . '/../include/functions.php';

$user = require_login();
if ($user['role'] === 'admin') {
    http_response_code(403);
    exit('Admin accounts cannot pay for bookings.');
}

$bookingId = (int) ($_GET['booking'] ?? $_POST['booking_id'] ?? 0);
if ($bookingId < 1) {
    flash_set('error', 'Choose a booking before starting checkout.');
    redirect('renter/bookings.php');
}

$booking = db_one(
    "SELECT b.id, b.car_id, b.start_date, b.end_date, b.days, b.total_price, b.status,
            c.brand, c.model
       FROM bookings b JOIN cars c ON c.id = b.car_id
      WHERE b.id = ? AND b.renter_id = ?",
    'ii',
    [$bookingId, (int) $user['id']]
);
if ($booking === null) {
    flash_set('error', 'Booking not found.');
    redirect('renter/bookings.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check()) {
        flash_set('error', 'Your session expired. Please try again.');
        redirect('pages/pay.php?booking=' . $bookingId);
    }

    mysqli_begin_transaction($conn);
    try {
        $lockedBooking = db_one(
            'SELECT id, total_price, status FROM bookings WHERE id = ? AND renter_id = ? FOR UPDATE',
            'ii',
            [$bookingId, (int) $user['id']]
        );
        if ($lockedBooking === null) {
            throw new RuntimeException('Booking not found.');
        }
        if ($lockedBooking['status'] === 'paid') {
            mysqli_commit($conn);
            flash_set('info', 'This booking has already been paid.');
            redirect('renter/bookings.php');
        }
        if ($lockedBooking['status'] !== 'accepted') {
            throw new RuntimeException('Payment is available only after the owner approves the booking.');
        }

        $reference = 'DEMO-' . strtoupper(bin2hex(random_bytes(6)));
        db_exec(
            "INSERT INTO payments (booking_id, amount, method, reference, status)
             VALUES (?, ?, 'demo', ?, 'paid')",
            'iis',
            [$bookingId, (int) $lockedBooking['total_price'], $reference]
        );
        $updated = db_exec(
            "UPDATE bookings SET status = 'paid'
              WHERE id = ? AND renter_id = ? AND status = 'accepted'",
            'ii',
            [$bookingId, (int) $user['id']]
        );
        if ($updated !== 1) {
            throw new RuntimeException('The booking status changed. Please check your bookings.');
        }
        $parties = booking_parties($bookingId);
        notify((int) $parties['owner_id'], 'payment', 'Payment received',
            $parties['renter_name'] . ' paid ' . money($lockedBooking['total_price']) . ' for your ' . $parties['car'] . '. Hand it over on ' . date('j M Y', strtotime($parties['start_date'])) . '.',
            'owner/booking.php?id=' . $bookingId);
        notify((int) $user['id'], 'payment', 'Payment confirmed',
            'Your ' . $parties['car'] . ' is reserved for ' . date('j M', strtotime($parties['start_date'])) . ' – ' . date('j M Y', strtotime($parties['end_date'])) . '. Reference ' . $reference . '.',
            'renter/booking.php?id=' . $bookingId);

        mysqli_commit($conn);
    } catch (RuntimeException $ex) {
        mysqli_rollback($conn);
        flash_set('error', $ex->getMessage());
        redirect('renter/bookings.php');
    } catch (Throwable $ex) {
        mysqli_rollback($conn);
        error_log($ex->getMessage());
        flash_set('error', 'The demo payment could not be completed. Please try again.');
        redirect('pages/pay.php?booking=' . $bookingId);
    }

    flash_set('success', 'Demo payment completed. No real money was charged.');
    redirect('renter/booking.php?id=' . $bookingId);
}

$page_title = 'Demo payment';
require __DIR__ . '/../include/header.php';
?>
<div class="container">
    <div class="panel payment-panel">
        <h1>Demo checkout</h1>
        <p class="payment-intro">Review your approved booking before completing the test payment.</p>

        <div class="payment-summary">
            <div><span>Car</span><strong><?= e($booking['brand'] . ' ' . $booking['model']) ?></strong></div>
            <div><span>Pick-up</span><strong><?= e(date('j M Y', strtotime($booking['start_date']))) ?></strong></div>
            <div><span>Return</span><strong><?= e(date('j M Y', strtotime($booking['end_date']))) ?></strong></div>
            <div><span>Rental period</span><strong><?= (int) $booking['days'] ?> <?= (int) $booking['days'] === 1 ? 'day' : 'days' ?></strong></div>
            <div class="payment-total"><span>Total</span><strong><?= e(money($booking['total_price'])) ?></strong></div>
        </div>

        <p class="payment-demo-note">Demo checkout only. No real payment will be charged.</p>
        <p class="fine" style="margin-bottom:14px">Free cancellation up to <?= FREE_CANCEL_HOURS ?> hours before pick-up. See the <a href="<?= e(url('pages/returns.php')) ?>">cancellation, refund &amp; return policy</a>.</p>

        <?php if ($booking['status'] === 'accepted'): ?>
            <form method="post" action="<?= e(url('pages/pay.php')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="booking_id" value="<?= (int) $booking['id'] ?>">
                <button class="btn btn-accent btn-lg btn-block" type="submit">Complete demo payment</button>
            </form>
        <?php elseif ($booking['status'] === 'paid'): ?>
            <p class="payment-state">This booking has already been paid.</p>
        <?php else: ?>
            <p class="payment-state">Payment is available after the owner approves this booking.</p>
        <?php endif; ?>

        <a class="payment-back" href="<?= e(url('renter/booking.php?id=' . (int) $booking['id'])) ?>">Back to booking</a>
    </div>
</div>
<?php require __DIR__ . '/../include/footer.php'; ?>
