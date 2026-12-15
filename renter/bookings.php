<?php
declare(strict_types=1);

require_once __DIR__ . '/../include/functions.php';

$user = require_login();

$bookings = db_all(
    "SELECT b.*, c.brand, c.model, c.location, c.id AS car_id, r.id AS reviewed
       FROM bookings b JOIN cars c ON c.id = b.car_id
       LEFT JOIN reviews r ON r.booking_id = b.id
      WHERE b.renter_id = ? ORDER BY b.id DESC",
    'i',
    [(int) $user['id']]
);

$page_title = 'My bookings';
require __DIR__ . '/../include/header.php';
?>
<div class="container">
    <div class="page-head">
        <div><h1>My bookings</h1><p>Track your rental requests and trips.</p></div>
        <a class="btn btn-dark" href="<?= e(url('pages/cars.php')) ?>">Find a car</a>
    </div>

    <div class="results" style="margin-top:24px">
        <?php if (!$bookings): ?>
            <div class="empty">
                <div class="empty-ico"><?= icon('calendar-days') ?></div>
                <h2>No bookings yet</h2>
                <p>Browse our cars and send your first rental request.</p>
                <a class="btn btn-dark" href="<?= e(url('pages/cars.php')) ?>">Browse cars</a>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Car</th><th>Location</th><th>Dates</th><th>Days</th><th>Total</th><th>Status</th><th>Next step</th></tr></thead>
                    <tbody>
                    <?php foreach ($bookings as $b): ?>
                        <tr>
                            <td><a href="<?= e(url('renter/booking.php?id=' . (int) $b['id'])) ?>"><b><?= e($b['brand'] . ' ' . $b['model']) ?></b></a></td>
                            <td><?= e($b['location']) ?></td>
                            <td><?= e(date('j M Y', strtotime($b['start_date']))) ?> → <?= e(date('j M Y', strtotime($b['end_date']))) ?></td>
                            <td><?= (int) $b['days'] ?></td>
                            <td><b><?= e(money($b['total_price'])) ?></b></td>
                            <td><?= booking_status_badge($b['status']) ?></td>
                            <td>
                                <?php if ($b['status'] === 'accepted'): ?>
                                    <a class="btn btn-accent btn-sm" href="<?= e(url('pages/pay.php?booking=' . (int) $b['id'])) ?>">Pay now (demo)</a>
                                <?php elseif ($b['status'] === 'paid' && $b['start_date'] <= date('Y-m-d')): ?>
                                    <a class="btn btn-accent btn-sm" href="<?= e(url('renter/booking.php?id=' . (int) $b['id'])) ?>">Confirm pick-up</a>
                                <?php elseif ($b['status'] === 'active'): ?>
                                    <a class="btn btn-dark btn-sm" href="<?= e(url('renter/booking.php?id=' . (int) $b['id'])) ?>">Return car</a>
                                <?php elseif ($b['status'] === 'completed' && $b['reviewed'] === null): ?>
                                    <a class="btn btn-ghost btn-sm" href="<?= e(url('renter/booking.php?id=' . (int) $b['id'])) ?>">Leave a review</a>
                                <?php else: ?>
                                    <a class="btn btn-ghost btn-sm" href="<?= e(url('renter/booking.php?id=' . (int) $b['id'])) ?>">View</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php require __DIR__ . '/../include/footer.php'; ?>
