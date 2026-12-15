<?php
declare(strict_types=1);

require_once __DIR__ . '/_helpers.php';

$ownerContext = owner_context();
$ownerId = $ownerContext['owner_id'];
$vehicles = db_all(
    "SELECT c.id, c.brand, c.model, c.year, c.price_per_day, c.status, c.is_available, c.created_at,
            cat.name AS category,
            (SELECT i.file_path FROM car_images i WHERE i.car_id = c.id
              ORDER BY i.is_primary DESC, i.id LIMIT 1) AS image,
            (SELECT COUNT(*) FROM bookings b WHERE b.car_id = c.id) AS booking_count,
            EXISTS(
                SELECT 1 FROM bookings b
                 WHERE b.car_id = c.id
                   AND (b.status IN ('active','return_requested')
                     OR (b.status = 'paid' AND b.start_date <= CURDATE()
                         AND (b.end_date > CURDATE() OR (b.start_date = b.end_date AND b.end_date = CURDATE()))))
            ) AS is_currently_rented
       FROM cars c
       JOIN categories cat ON cat.id = c.category_id
      WHERE c.owner_id = ? ORDER BY c.created_at DESC",
    'i',
    [$ownerId]
);

$ownerTitle = 'My vehicles';
$ownerActivePage = 'vehicles';
require __DIR__ . '/_layout_top.php';
?>
<section class="owner-welcome">
    <div>
        <p class="owner-eyebrow">YOUR LISTINGS</p>
        <h2>My vehicles</h2>
        <p>Review your vehicle details, listing status, and booking activity.</p>
    </div>
    <a class="btn btn-dark" href="<?= e(url('owner/vehicle_create.php')) ?>">Add a car</a>
</section>

<?php if ($vehicles): ?>
    <section class="owner-panel owner-table-panel">
        <div class="owner-panel-heading">
            <div><h2>All vehicles</h2><p><?= count($vehicles) ?> listing<?= count($vehicles) === 1 ? '' : 's' ?></p></div>
        </div>
        <div class="owner-table-scroll">
            <table class="owner-table">
                <thead><tr><th>Vehicle</th><th>Category</th><th>Daily rate</th><th>Bookings</th><th>Listing</th><th>Availability</th><th>Manage</th></tr></thead>
                <tbody>
                <?php foreach ($vehicles as $vehicle): ?>
                    <tr>
                        <td>
                            <div class="owner-vehicle">
                                <?= car_image($vehicle, 'owner-vehicle-image') ?>
                                <span><b><?= e($vehicle['brand'] . ' ' . $vehicle['model']) ?></b><small><?= (int) $vehicle['year'] ?></small></span>
                            </div>
                        </td>
                        <td><?= e($vehicle['category']) ?></td>
                        <td><b><?= e(money($vehicle['price_per_day'])) ?></b></td>
                        <td><?= (int) $vehicle['booking_count'] ?></td>
                        <td><span class="owner-listing-status owner-listing-<?= e($vehicle['status']) ?>"><?= e($vehicle['status']) ?></span></td>
                        <td>
                            <?php
                            $availabilityLabel = (int) $vehicle['is_currently_rented'] === 1
                                ? 'Rented'
                                : ((int) $vehicle['is_available'] === 1 ? 'Available' : 'Unavailable');
                            $availabilityClass = strtolower($availabilityLabel);
                            ?>
                            <span class="owner-listing-status owner-availability-<?= e($availabilityClass) ?>"><?= e($availabilityLabel) ?></span>
                            <form class="owner-availability-form" method="post" action="<?= e(url('owner/vehicle_availability.php')) ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="car_id" value="<?= (int) $vehicle['id'] ?>">
                                <input type="hidden" name="availability" value="<?= (int) $vehicle['is_available'] === 1 ? 'unavailable' : 'available' ?>">
                                <button class="owner-action-link" type="submit"><?= (int) $vehicle['is_available'] === 1 ? 'Set unavailable' : 'Set available' ?></button>
                            </form>
                        </td>
                        <td>
                            <div class="owner-manage-actions">
                                <a class="owner-view-link" href="<?= e(url('owner/vehicle.php?id=' . (int) $vehicle['id'])) ?>">Details</a>
                                <a class="owner-view-link" href="<?= e(url('owner/vehicle_edit.php?id=' . (int) $vehicle['id'])) ?>">Edit</a>
                                <form method="post" action="<?= e(url('owner/vehicle_delete.php')) ?>"
                                      onsubmit="return confirm('Delete this vehicle permanently? This cannot be undone.');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="car_id" value="<?= (int) $vehicle['id'] ?>">
                                    <button class="owner-view-link owner-delete-link" type="submit"
                                            <?= (int) $vehicle['booking_count'] > 0 ? 'disabled title="Vehicles with booking history cannot be deleted."' : '' ?>>Delete</button>
                                </form>
                            </div>
                            <?php if ((int) $vehicle['booking_count'] > 0): ?><small class="owner-table-note">Has booking history</small><?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
<?php else: ?>
    <section class="owner-panel owner-empty-table">
        <span><?= icon('truck') ?></span>
        <b>No vehicles listed yet</b>
        <p>Submit your first vehicle for review to get started.</p>
        <a class="btn btn-accent" href="<?= e(url('owner/vehicle_create.php')) ?>">Add a car</a>
    </section>
<?php endif; ?>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
