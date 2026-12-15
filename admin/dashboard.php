<?php
declare(strict_types=1);

require_once __DIR__ . '/_helpers.php';

$adminContext = admin_context();
$stats = db_one(
    "SELECT (SELECT COUNT(*) FROM users WHERE role = 'renter') AS renters,
            (SELECT COUNT(*) FROM users WHERE role = 'owner') AS owners,
            (SELECT COUNT(*) FROM cars WHERE status = 'approved') AS live_cars,
            (SELECT COUNT(*) FROM bookings) AS bookings,
            (SELECT COUNT(*) FROM bookings WHERE status IN ('paid','active','return_requested')) AS in_progress,
            (SELECT COALESCE(SUM(p.amount - b.refund_amount), 0) FROM payments p JOIN bookings b ON b.id = p.booking_id WHERE p.status = 'paid') AS gross,
            (SELECT COALESCE(SUM(b.commission), 0) FROM payments p JOIN bookings b ON b.id = p.booking_id WHERE p.status = 'paid') AS commission,
            (SELECT COALESCE(SUM(refund_amount), 0) FROM bookings) AS refunds"
) ?? [];

$pendingOwners = db_all(
    "SELECT u.id, u.full_name, u.email, u.created_at, p.id_document
       FROM users u JOIN owner_profiles p ON p.user_id = u.id
      WHERE p.approval_status = 'pending' ORDER BY u.created_at LIMIT 5"
);
$pendingCars = db_all(
    "SELECT c.id, c.brand, c.model, c.year, c.price_per_day, c.created_at, u.full_name AS owner_name,
            (SELECT file_path FROM car_images i WHERE i.car_id = c.id ORDER BY i.is_primary DESC, i.id LIMIT 1) AS image
       FROM cars c JOIN users u ON u.id = c.owner_id
      WHERE c.status = 'pending' ORDER BY c.created_at LIMIT 5"
);
$issues = db_all(
    "SELECT b.id, b.return_note, b.status, c.brand, c.model, u.full_name AS renter_name
       FROM bookings b JOIN cars c ON c.id = b.car_id JOIN users u ON u.id = b.renter_id
      WHERE b.return_issue = 1 ORDER BY b.return_requested_at DESC LIMIT 5"
);
$recent = db_all(
    "SELECT b.id, b.start_date, b.end_date, b.total_price, b.status, c.brand, c.model, u.full_name AS renter_name
       FROM bookings b JOIN cars c ON c.id = b.car_id JOIN users u ON u.id = b.renter_id
      ORDER BY b.created_at DESC LIMIT 8"
);

$adminTitle = 'Dashboard';
$adminActivePage = 'dashboard';
$here = 'admin/dashboard.php';
require __DIR__ . '/_layout_top.php';
?>
<section class="owner-welcome">
    <div>
        <p class="owner-eyebrow">PLATFORM OVERVIEW</p>
        <h2>Welcome, <?= e(explode(' ', (string) $adminContext['user']['full_name'])[0]) ?></h2>
        <p>Approve owners and vehicles, follow bookings and handle support requests.</p>
    </div>
</section>

<section class="owner-stats" aria-label="Platform summary">
    <article class="owner-stat-card"><span class="owner-stat-icon"><?= icon('users') ?></span><div><b><?= (int) $stats['renters'] ?> / <?= (int) $stats['owners'] ?></b><span>Renters / owners</span></div></article>
    <article class="owner-stat-card"><span class="owner-stat-icon"><?= icon('truck') ?></span><div><b><?= (int) $stats['live_cars'] ?></b><span>Live vehicles</span></div></article>
    <article class="owner-stat-card"><span class="owner-stat-icon"><?= icon('calendar-days') ?></span><div><b><?= (int) $stats['bookings'] ?></b><span>Bookings (<?= (int) $stats['in_progress'] ?> in progress)</span></div></article>
    <article class="owner-stat-card"><span class="owner-stat-icon"><?= icon('banknotes') ?></span><div><b><?= e(money($stats['commission'])) ?></b><span>Commission earned</span></div></article>
</section>

<div class="owner-primary-grid">
    <section class="owner-panel owner-table-panel">
        <div class="owner-panel-heading">
            <div><h2>Owners awaiting approval</h2><p><?= $adminContext['counts']['owners'] ?> pending</p></div>
            <a class="owner-view-link" href="<?= e(url('admin/owners.php?status=pending')) ?>">View all</a>
        </div>
        <?php if ($pendingOwners): ?>
            <div class="owner-table-scroll">
                <table class="owner-table admin-compact">
                    <tbody>
                    <?php foreach ($pendingOwners as $o): ?>
                        <tr>
                            <td><b><?= e($o['full_name']) ?></b><small><?= e($o['email']) ?> · joined <?= e(date('j M Y', strtotime($o['created_at']))) ?></small></td>
                            <td><?= $o['id_document'] ? '<span class="owner-listing-status owner-listing-approved">ID uploaded</span>' : '<span class="owner-listing-status owner-listing-pending">No ID yet</span>' ?></td>
                            <td><div class="owner-request-actions">
                                <?= admin_button('owner_approve', (int) $o['id'], $here, 'Approve', 'btn-accent') ?>
                                <a class="owner-view-link" href="<?= e(url('admin/owners.php?status=pending')) ?>">Review</a>
                            </div></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="owner-empty-small"><span><?= icon('check-circle') ?></span><b>All caught up</b><p>No owners are waiting for approval.</p></div>
        <?php endif; ?>
    </section>

    <section class="owner-panel">
        <div class="owner-panel-heading"><div><h2>Revenue</h2><p>From completed payments</p></div></div>
        <div class="owner-detail-grid admin-money-grid">
            <div><small>Gross bookings</small><b><?= e(money($stats['gross'])) ?></b></div>
            <div><small>Commission (<?= (int) round(COMMISSION_RATE * 100) ?>%)</small><b><?= e(money($stats['commission'])) ?></b></div>
            <div><small>Refunded</small><b><?= e(money($stats['refunds'])) ?></b></div>
            <div><small>Owed to owners</small><b><?= e(money((int) $stats['gross'] - (int) $stats['commission'])) ?></b></div>
        </div>
        <a class="owner-view-link" href="<?= e(url('admin/payments.php')) ?>">View payments</a>
    </section>
</div>

<section class="owner-panel owner-table-panel">
    <div class="owner-panel-heading">
        <div><h2>Vehicles awaiting review</h2><p><?= $adminContext['counts']['cars'] ?> pending</p></div>
        <a class="owner-view-link" href="<?= e(url('admin/cars.php?status=pending')) ?>">View all</a>
    </div>
    <?php if ($pendingCars): ?>
        <div class="owner-table-scroll">
            <table class="owner-table">
                <thead><tr><th>Vehicle</th><th>Owner</th><th>Daily rate</th><th>Submitted</th><th>Actions</th></tr></thead>
                <tbody>
                <?php foreach ($pendingCars as $c): ?>
                    <tr>
                        <td><div class="owner-vehicle"><?= car_image($c, 'owner-vehicle-image') ?><span><a class="owner-table-link" href="<?= e(url('admin/car.php?id=' . (int) $c['id'])) ?>"><b><?= e($c['brand'] . ' ' . $c['model']) ?></b></a><small><?= (int) $c['year'] ?></small></span></div></td>
                        <td><?= e($c['owner_name']) ?></td>
                        <td><?= e(money($c['price_per_day'])) ?></td>
                        <td><?= e(date('j M Y', strtotime($c['created_at']))) ?></td>
                        <td><div class="owner-request-actions">
                            <?= admin_button('car_approve', (int) $c['id'], $here, 'Approve', 'btn-accent') ?>
                            <?= admin_button('car_reject', (int) $c['id'], $here, 'Reject') ?>
                        </div></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="owner-empty-small"><span><?= icon('check-circle') ?></span><b>No vehicles to review</b><p>New listings will appear here.</p></div>
    <?php endif; ?>
</section>

<?php if ($issues): ?>
    <section class="owner-panel owner-table-panel">
        <div class="owner-panel-heading"><div><h2>Reported problems on returns</h2><p>Renters reported an issue with these cars</p></div></div>
        <div class="owner-table-scroll">
            <table class="owner-table">
                <thead><tr><th>Booking</th><th>Renter</th><th>Report</th><th>Status</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($issues as $i): ?>
                    <tr>
                        <td><b>#<?= (int) $i['id'] ?> <?= e($i['brand'] . ' ' . $i['model']) ?></b></td>
                        <td><?= e($i['renter_name']) ?></td>
                        <td><?= e($i['return_note']) ?></td>
                        <td><?= booking_status_badge($i['status']) ?></td>
                        <td><a class="owner-view-link" href="<?= e(url('admin/booking.php?id=' . (int) $i['id'])) ?>">Open</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
<?php endif; ?>

<section class="owner-panel owner-table-panel">
    <div class="owner-panel-heading">
        <div><h2>Latest bookings</h2><p>Across all owners</p></div>
        <a class="owner-view-link" href="<?= e(url('admin/bookings.php')) ?>">View all</a>
    </div>
    <?php if ($recent): ?>
        <div class="owner-table-scroll">
            <table class="owner-table">
                <thead><tr><th>#</th><th>Vehicle</th><th>Renter</th><th>Dates</th><th>Total</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach ($recent as $b): ?>
                    <tr>
                        <td><a class="owner-table-link" href="<?= e(url('admin/booking.php?id=' . (int) $b['id'])) ?>">#<?= (int) $b['id'] ?></a></td>
                        <td><?= e($b['brand'] . ' ' . $b['model']) ?></td>
                        <td><?= e($b['renter_name']) ?></td>
                        <td><?= e(date('j M', strtotime($b['start_date']))) ?> – <?= e(date('j M Y', strtotime($b['end_date']))) ?></td>
                        <td><?= e(money($b['total_price'])) ?></td>
                        <td><?= booking_status_badge($b['status']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="owner-empty-small"><span><?= icon('calendar-days') ?></span><b>No bookings yet</b></div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
