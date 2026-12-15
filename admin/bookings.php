<?php
declare(strict_types=1);

require_once __DIR__ . '/_helpers.php';

$adminContext = admin_context();
$statuses = ['pending', 'accepted', 'paid', 'active', 'return_requested', 'completed', 'rejected', 'cancelled'];
$status = in_array($_GET['status'] ?? '', $statuses, true) ? (string) $_GET['status'] : '';
$issuesOnly = ($_GET['issues'] ?? '') === '1';
$bookings = db_all(
    "SELECT b.id, b.start_date, b.end_date, b.days, b.total_price, b.status, b.return_issue, b.refund_amount,
            c.id AS car_id, c.brand, c.model, r.full_name AS renter_name, o.full_name AS owner_name
       FROM bookings b
       JOIN cars c ON c.id = b.car_id
       JOIN users r ON r.id = b.renter_id
       JOIN users o ON o.id = c.owner_id
      WHERE (? = '' OR b.status = ?) AND (? = 0 OR b.return_issue = 1)
      ORDER BY b.created_at DESC LIMIT 300",
    'ssi',
    [$status, $status, $issuesOnly ? 1 : 0]
);

$adminTitle = 'Bookings';
$adminActivePage = 'bookings';
require __DIR__ . '/_layout_top.php';
?>
<section class="owner-welcome">
    <div>
        <p class="owner-eyebrow">RENTALS</p>
        <h2>All bookings</h2>
        <p>Follow every rental from request to return, cancel with refunds and resolve reported problems.</p>
    </div>
    <?php if ($adminContext['counts']['issues'] > 0): ?>
        <a class="btn <?= $issuesOnly ? 'btn-dark' : 'btn-accent' ?>" href="<?= e(url('admin/bookings.php' . ($issuesOnly ? '' : '?issues=1'))) ?>">
            <?= $issuesOnly ? 'Show all' : 'Reported problems (' . $adminContext['counts']['issues'] . ')' ?>
        </a>
    <?php endif; ?>
</section>

<section class="owner-panel owner-table-panel">
    <div class="owner-panel-heading owner-booking-heading">
        <div><h2><?= $status === '' ? 'All statuses' : e(booking_status_label($status)) ?></h2><p><?= count($bookings) ?> result<?= count($bookings) === 1 ? '' : 's' ?></p></div>
        <form class="owner-filter-form" method="get">
            <?php if ($issuesOnly): ?><input type="hidden" name="issues" value="1"><?php endif; ?>
            <label class="sr-only" for="bookingStatus">Filter</label>
            <select id="bookingStatus" name="status" onchange="this.form.submit()">
                <option value="">All statuses</option>
                <?php foreach ($statuses as $s): ?><option value="<?= $s ?>" <?= $status === $s ? 'selected' : '' ?>><?= e(booking_status_label($s)) ?></option><?php endforeach; ?>
            </select>
        </form>
    </div>
    <?php if ($bookings): ?>
        <div class="owner-table-scroll">
            <table class="owner-table">
                <thead><tr><th>#</th><th>Vehicle</th><th>Renter</th><th>Owner</th><th>Dates</th><th>Total</th><th>Status</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($bookings as $b): ?>
                    <tr>
                        <td>#<?= (int) $b['id'] ?></td>
                        <td><a class="owner-table-link" href="<?= e(url('admin/car.php?id=' . (int) $b['car_id'])) ?>"><?= e($b['brand'] . ' ' . $b['model']) ?></a></td>
                        <td><?= e($b['renter_name']) ?></td>
                        <td><?= e($b['owner_name']) ?></td>
                        <td><?= e(date('j M', strtotime($b['start_date']))) ?> – <?= e(date('j M Y', strtotime($b['end_date']))) ?><small><?= (int) $b['days'] ?> day<?= (int) $b['days'] === 1 ? '' : 's' ?></small></td>
                        <td><?= e(money($b['total_price'])) ?><?php if ((int) $b['refund_amount'] > 0): ?><small>Refunded <?= e(money($b['refund_amount'])) ?></small><?php endif; ?></td>
                        <td><?= booking_status_badge($b['status']) ?><?php if ((int) $b['return_issue'] === 1): ?><small class="warn-text">Problem reported</small><?php endif; ?></td>
                        <td><a class="owner-view-link" href="<?= e(url('admin/booking.php?id=' . (int) $b['id'])) ?>">Open</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="owner-empty-table"><span><?= icon('calendar-days') ?></span><b>No bookings found</b></div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
