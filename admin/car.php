<?php
declare(strict_types=1);

require_once __DIR__ . '/_helpers.php';

$adminContext = admin_context();
$carId = (int) ($_GET['id'] ?? 0);
$car = db_one(
    "SELECT c.*, cat.name AS category, u.full_name AS owner_name, u.email AS owner_email, u.phone AS owner_phone,
            p.approval_status AS owner_status
       FROM cars c
       JOIN categories cat ON cat.id = c.category_id
       JOIN users u ON u.id = c.owner_id
       LEFT JOIN owner_profiles p ON p.user_id = c.owner_id
      WHERE c.id = ?",
    'i',
    [$carId]
);
if ($car === null) {
    flash_set('error', 'Vehicle not found.');
    redirect('admin/cars.php');
}
$images = db_all('SELECT file_path FROM car_images WHERE car_id = ? ORDER BY is_primary DESC, id', 'i', [$carId]);
$bookings = db_all(
    "SELECT b.id, b.start_date, b.end_date, b.total_price, b.status, u.full_name AS renter_name
       FROM bookings b JOIN users u ON u.id = b.renter_id WHERE b.car_id = ? ORDER BY b.created_at DESC LIMIT 10",
    'i',
    [$carId]
);

$adminTitle = $car['brand'] . ' ' . $car['model'];
$adminActivePage = 'cars';
$here = 'admin/car.php?id=' . $carId;
require __DIR__ . '/_layout_top.php';
?>
<div class="owner-detail-actions">
    <a class="owner-view-link" href="<?= e(url('admin/cars.php')) ?>">&larr; All vehicles</a>
    <div class="owner-request-actions">
        <span class="owner-listing-status owner-listing-<?= e($car['status']) ?>"><?= e($car['status']) ?></span>
        <?php if ($car['status'] !== 'approved'): ?><?= admin_button('car_approve', $carId, $here, 'Approve', 'btn-accent') ?><?php endif; ?>
        <?php if ($car['status'] === 'pending'): ?><?= admin_button('car_reject', $carId, $here, 'Reject') ?><?php endif; ?>
        <?php if ($car['status'] === 'approved'): ?><?= admin_button('car_hide', $carId, $here, 'Hide', 'btn-ghost', 'Hide this listing from renters?') ?><?php endif; ?>
        <?php if ($car['status'] === 'approved'): ?><a class="owner-view-link" href="<?= e(url('pages/car_details.php?id=' . $carId)) ?>">Public page</a><?php endif; ?>
    </div>
</div>

<?php if (($car['owner_status'] ?? '') !== 'approved'): ?>
    <div class="owner-verification"><?= icon('shield-check') ?><div><b>The owner is not approved yet</b><p>Approve the owner on the <a href="<?= e(url('admin/owners.php')) ?>">owner approvals</a> page before publishing this car.</p></div></div>
<?php endif; ?>

<section class="owner-panel owner-vehicle-detail">
    <div class="owner-detail-gallery">
        <?php if ($images): ?>
            <?php foreach ($images as $image): ?><img src="<?= e(url($image['file_path'])) ?>" alt="" loading="lazy"><?php endforeach; ?>
        <?php else: ?>
            <div class="owner-detail-no-image"><?= icon('photo') ?><span>No photos uploaded</span></div>
        <?php endif; ?>
    </div>
    <div class="owner-detail-heading">
        <div>
            <p class="owner-eyebrow"><?= e($car['category']) ?> · <?= (int) $car['year'] ?></p>
            <h2><?= e($car['brand'] . ' ' . $car['model']) ?></h2>
            <p><?= e($car['location']) ?></p>
        </div>
        <strong><?= e(money($car['price_per_day'])) ?><small> / day</small></strong>
    </div>
    <div class="owner-detail-grid">
        <div><small>Plate</small><b><?= e($car['plate_no']) ?></b></div>
        <div><small>Transmission / fuel</small><b><?= e($car['transmission'] . ' · ' . $car['fuel']) ?></b></div>
        <div><small>Seats</small><b><?= (int) $car['seats'] ?></b></div>
        <div><small>Owner</small><b><?= e($car['owner_name']) ?></b></div>
        <div><small>Owner contact</small><b><?= e($car['owner_email']) ?> · <?= e($car['owner_phone']) ?></b></div>
        <div><small>Available to book</small><b><?= (int) $car['is_available'] === 1 ? 'Yes' : 'No (owner choice)' ?></b></div>
    </div>
    <div class="owner-detail-description">
        <h3>Description</h3>
        <p><?= nl2br(e($car['description'] ?: 'No description was added.')) ?></p>
    </div>
</section>

<section class="owner-panel owner-table-panel">
    <div class="owner-panel-heading"><div><h2>Recent bookings</h2></div></div>
    <?php if ($bookings): ?>
        <div class="owner-table-scroll">
            <table class="owner-table">
                <thead><tr><th>#</th><th>Renter</th><th>Dates</th><th>Total</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach ($bookings as $b): ?>
                    <tr>
                        <td><a class="owner-table-link" href="<?= e(url('admin/booking.php?id=' . (int) $b['id'])) ?>">#<?= (int) $b['id'] ?></a></td>
                        <td><?= e($b['renter_name']) ?></td>
                        <td><?= e(date('j M Y', strtotime($b['start_date']))) ?> – <?= e(date('j M Y', strtotime($b['end_date']))) ?></td>
                        <td><?= e(money($b['total_price'])) ?></td>
                        <td><?= booking_status_badge($b['status']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <p class="owner-detail-no-bookings">No bookings for this vehicle yet.</p>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
