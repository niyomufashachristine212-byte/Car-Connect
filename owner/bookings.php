<?php
declare(strict_types=1);

require_once __DIR__ . '/_helpers.php';

$ownerContext = owner_context();
$ownerId = $ownerContext['owner_id'];
$allowedStatuses = ['pending', 'accepted', 'paid', 'active', 'completed', 'rejected', 'cancelled'];
$statusFilter = isset($_GET['status']) && is_string($_GET['status']) && in_array($_GET['status'], $allowedStatuses, true)
    ? $_GET['status']
    : '';
$carId = isset($_GET['car_id']) ? max(0, (int) $_GET['car_id']) : 0;
$where = ['c.owner_id = ?'];
$types = 'i';
$params = [$ownerId];
if ($statusFilter !== '') {
    $where[] = 'b.status = ?';
    $types .= 's';
    $params[] = $statusFilter;
}
if ($carId > 0) {
    $where[] = 'c.id = ?';
    $types .= 'i';
    $params[] = $carId;
}
$bookings = db_all(
    "SELECT b.id, b.start_date, b.end_date, b.days, b.total_price, b.status, b.note, b.created_at,
            c.id AS car_id, c.brand, c.model, c.location, u.full_name AS renter_name
       FROM bookings b
       JOIN cars c ON c.id = b.car_id
       JOIN users u ON u.id = b.renter_id
      WHERE " . implode(' AND ', $where) . "
      ORDER BY b.created_at DESC",
    $types,
    $params
);

$ownerTitle = 'Booking requests';
$ownerActivePage = 'bookings';
require __DIR__ . '/_layout_top.php';
?>
<section class="owner-welcome">
    <div>
        <p class="owner-eyebrow">RENTAL ACTIVITY</p>
        <h2>Booking requests</h2>
        <p>Review incoming requests and track each rental through payment and completion.</p>
    </div>
    <a class="btn btn-ghost" href="<?= e(url('owner/dashboard.php')) ?>">Dashboard</a>
</section>

<?php if (!$ownerContext['can_manage_bookings']): ?>
    <div class="owner-verification">
        <?= icon('shield-check') ?>
        <div><b>Booking actions are unavailable</b><p>Your owner account and profile must be approved before you can approve or decline requests.</p></div>
    </div>
<?php endif; ?>

<section class="owner-panel owner-table-panel">
    <div class="owner-panel-heading owner-booking-heading">
        <div><h2><?= $statusFilter === '' ? 'All bookings' : e(ucfirst($statusFilter) . ' bookings') ?></h2><p><?= count($bookings) ?> result<?= count($bookings) === 1 ? '' : 's' ?></p></div>
        <form class="owner-filter-form" method="get">
            <?php if ($carId > 0): ?><input type="hidden" name="car_id" value="<?= $carId ?>"><?php endif; ?>
            <label class="sr-only" for="bookingStatus">Filter by booking status</label>
            <select id="bookingStatus" name="status" onchange="this.form.submit()">
                <option value="">All statuses</option>
                <?php foreach ($allowedStatuses as $status): ?>
                    <option value="<?= e($status) ?>" <?= $statusFilter === $status ? 'selected' : '' ?>><?= e(ucfirst($status)) ?></option>
                <?php endforeach; ?>
            </select>
        </form>
    </div>
    <?php if ($bookings): ?>
        <div class="owner-table-scroll">
            <table class="owner-table owner-bookings-table">
                <thead><tr><th>Vehicle</th><th>Renter</th><th>Rental dates</th><th>Days</th><th>Total</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                <?php foreach ($bookings as $booking): ?>
                    <tr>
                        <td>
                            <a class="owner-table-link" href="<?= e(url('owner/vehicle.php?id=' . (int) $booking['car_id'])) ?>">
                                <b><?= e($booking['brand'] . ' ' . $booking['model']) ?></b>
                            </a>
                            <small><?= e($booking['location']) ?></small>
                        </td>
                        <td><?= e($booking['renter_name']) ?></td>
                        <td><?= e(date('j M Y', strtotime($booking['start_date']))) ?> to <?= e(date('j M Y', strtotime($booking['end_date']))) ?></td>
                        <td><?= (int) $booking['days'] ?></td>
                        <td><b><?= e(money($booking['total_price'])) ?></b></td>
                        <td><span class="status status-<?= e($booking['status']) ?>"><?= e($booking['status']) ?></span></td>
                        <td>
                            <?php if ($booking['status'] === 'pending' && $ownerContext['can_manage_bookings']): ?>
                                <div class="owner-request-actions">
                                    <form method="post" action="<?= e(url('owner/booking_action.php')) ?>">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="booking_id" value="<?= (int) $booking['id'] ?>">
                                        <input type="hidden" name="decision" value="accept">
                                        <button class="btn btn-accent btn-sm" type="submit">Approve</button>
                                    </form>
                                    <form method="post" action="<?= e(url('owner/booking_action.php')) ?>">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="booking_id" value="<?= (int) $booking['id'] ?>">
                                        <input type="hidden" name="decision" value="reject">
                                        <button class="btn btn-ghost btn-sm" type="submit">Decline</button>
                                    </form>
                                </div>
                            <?php elseif ($booking['status'] === 'accepted'): ?>
                                <span class="owner-table-note">Awaiting renter payment</span>
                            <?php else: ?>
                                <span class="owner-table-note">No action needed</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php if ($booking['note'] !== ''): ?>
                        <tr class="owner-booking-note"><td colspan="7"><b>Renter note:</b> <?= e($booking['note']) ?></td></tr>
                    <?php endif; ?>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="owner-empty-table">
            <span><?= icon('calendar-days') ?></span>
            <b>No booking requests<?= $statusFilter !== '' ? ' with this status' : '' ?></b>
            <p>Requests from renters will appear here when your approved cars are booked.</p>
        </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
