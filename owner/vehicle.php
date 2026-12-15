<?php
declare(strict_types=1);

require_once __DIR__ . '/_helpers.php';

$ownerContext = owner_context();
$ownerId = $ownerContext['owner_id'];
$vehicleId = (int) ($_GET['id'] ?? 0);
$vehicle = $vehicleId > 0
    ? db_one(
        "SELECT c.*, cat.name AS category
           FROM cars c JOIN categories cat ON cat.id = c.category_id
          WHERE c.id = ? AND c.owner_id = ?",
        'ii',
        [$vehicleId, $ownerId]
    )
    : null;

if ($vehicle === null) {
    http_response_code(404);
}

$images = $vehicle
    ? db_all('SELECT file_path, is_primary FROM car_images WHERE car_id = ? ORDER BY is_primary DESC, id', 'i', [$vehicleId])
    : [];
$bookingCount = $vehicle
    ? db_one('SELECT COUNT(*) AS total FROM bookings WHERE car_id = ?', 'i', [$vehicleId])
    : null;
$bookings = $vehicle
    ? db_all(
        "SELECT b.id, b.start_date, b.end_date, b.total_price, b.status, u.full_name AS renter_name
           FROM bookings b JOIN users u ON u.id = b.renter_id
          WHERE b.car_id = ? ORDER BY b.created_at DESC LIMIT 5",
        'i',
        [$vehicleId]
    )
    : [];

$ownerTitle = $vehicle ? $vehicle['brand'] . ' ' . $vehicle['model'] : 'Vehicle not found';
$ownerActivePage = 'vehicles';
require __DIR__ . '/_layout_top.php';
?>
<?php if (!$vehicle): ?>
    <section class="owner-panel owner-empty-table">
        <span><?= icon('truck') ?></span>
        <b>Vehicle not found</b>
        <p>This vehicle does not exist or is not part of your listings.</p>
        <a class="btn btn-dark" href="<?= e(url('owner/vehicles.php')) ?>">Back to vehicles</a>
    </section>
<?php else: ?>
    <div class="owner-detail-actions">
        <a class="owner-view-link" href="<?= e(url('owner/vehicles.php')) ?>">&larr; My vehicles</a>
        <div class="owner-request-actions">
            <span class="owner-listing-status owner-listing-<?= e($vehicle['status']) ?>"><?= e($vehicle['status']) ?></span>
            <span class="owner-listing-status owner-availability-<?= (int) $vehicle['is_available'] === 1 ? 'available' : 'unavailable' ?>"><?= (int) $vehicle['is_available'] === 1 ? 'Available' : 'Unavailable' ?></span>
            <a class="owner-view-link" href="<?= e(url('owner/vehicle_edit.php?id=' . $vehicleId)) ?>">Edit</a>
        </div>
    </div>

    <?php if ($vehicle['status'] === 'rejected'): ?>
        <div class="owner-verification">
            <?= icon('shield-check') ?>
            <div><b>This listing was not approved</b><p>Edit the details or photos and save to send it for review again.</p></div>
        </div>
    <?php elseif ($vehicle['status'] === 'hidden'): ?>
        <div class="owner-verification">
            <?= icon('shield-check') ?>
            <div><b>This listing was hidden by an administrator</b><p>Contact support to find out why and how to restore it.</p></div>
        </div>
    <?php elseif ($vehicle['status'] !== 'approved'): ?>
        <div class="owner-verification">
            <?= icon('shield-check') ?>
            <div><b>This listing is not public yet</b><p>Renters can book this vehicle after the listing has been approved.</p></div>
        </div>
    <?php endif; ?>

    <section class="owner-panel owner-vehicle-detail">
        <div class="owner-detail-gallery">
            <?php if ($images): ?>
                <?php foreach ($images as $image): ?>
                    <img src="<?= e(url($image['file_path'])) ?>"
                         alt="<?= e($vehicle['brand'] . ' ' . $vehicle['model']) ?>"
                         <?= (int) $image['is_primary'] === 1 ? 'fetchpriority="high"' : 'loading="lazy"' ?>>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="owner-detail-no-image"><?= icon('photo') ?><span>No photos uploaded</span></div>
            <?php endif; ?>
        </div>
        <div class="owner-detail-heading">
            <div>
                <p class="owner-eyebrow"><?= e($vehicle['category']) ?> · <?= (int) $vehicle['year'] ?></p>
                <h2><?= e($vehicle['brand'] . ' ' . $vehicle['model']) ?></h2>
                <p><?= e($vehicle['location']) ?></p>
            </div>
            <strong><?= e(money($vehicle['price_per_day'])) ?><small> / day</small></strong>
        </div>
        <div class="owner-detail-grid">
            <div><small>Registration plate</small><b><?= e($vehicle['plate_no']) ?></b></div>
            <div><small>Transmission</small><b><?= e($vehicle['transmission']) ?></b></div>
            <div><small>Fuel</small><b><?= e($vehicle['fuel']) ?></b></div>
            <div><small>Seats</small><b><?= (int) $vehicle['seats'] ?></b></div>
            <div><small>Submitted</small><b><?= e(date('j M Y', strtotime($vehicle['created_at']))) ?></b></div>
            <div><small>Total bookings</small><b><?= (int) ($bookingCount['total'] ?? 0) ?></b></div>
            <div><small>Colour</small><b><?= e($vehicle['exterior_color'] ?: '—') ?></b></div>
            <div><small>Engine / doors</small><b><?= e(($vehicle['engine'] ?: '—') . ' · ' . ($vehicle['doors'] ?? '—') . ' doors') ?></b></div>
            <div><small>Mileage</small><b><?= $vehicle['mileage_km'] !== null ? e(number_format((int) $vehicle['mileage_km'])) . ' km' : '—' ?></b></div>
            <div><small>Insurance</small><b><?= e(insurance_label($vehicle['insurance'])) ?></b></div>
            <div><small>Minimum rental</small><b><?= (int) $vehicle['min_days'] ?> day<?= (int) $vehicle['min_days'] === 1 ? '' : 's' ?></b></div>
            <div><small>Pick-up address</small><b><?= e($vehicle['pickup_address'] ?: 'Not set') ?></b></div>
        </div>
        <?php if ($featureLabels = car_feature_labels((string) $vehicle['features'])): ?>
            <div class="owner-detail-description"><h3>Features</h3><ul class="feature-list"><?php foreach ($featureLabels as $label): ?><li><?= icon('check-circle') ?> <?= e($label) ?></li><?php endforeach; ?></ul></div>
        <?php else: ?>
            <div class="owner-detail-description"><p>No features listed yet. <a class="owner-table-link" href="<?= e(url('owner/vehicle_edit.php?id=' . $vehicleId)) ?>">Add them</a> so renters know what the car offers.</p></div>
        <?php endif; ?>
        <div class="owner-detail-description">
            <h3>Description</h3>
            <p><?= nl2br(e($vehicle['description'] ?: 'No description was added.')) ?></p>
        </div>
    </section>

    <section class="owner-panel owner-table-panel">
        <div class="owner-panel-heading">
            <div><h2>Recent bookings</h2><p>Bookings for this vehicle</p></div>
            <a class="owner-view-link" href="<?= e(url('owner/bookings.php?car_id=' . $vehicleId)) ?>">View all</a>
        </div>
        <?php if ($bookings): ?>
            <div class="owner-table-scroll">
                <table class="owner-table">
                    <thead><tr><th>Renter</th><th>Dates</th><th>Total</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach ($bookings as $booking): ?>
                        <tr>
                            <td><?= e($booking['renter_name']) ?></td>
                            <td><?= e(date('j M Y', strtotime($booking['start_date']))) ?> to <?= e(date('j M Y', strtotime($booking['end_date']))) ?></td>
                            <td><b><?= e(money($booking['total_price'])) ?></b></td>
                            <td><a href="<?= e(url('owner/booking.php?id=' . (int) $booking['id'])) ?>"><?= booking_status_badge($booking['status']) ?></a></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p class="owner-detail-no-bookings">No booking requests have been made for this vehicle.</p>
        <?php endif; ?>
    </section>
<?php endif; ?>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
