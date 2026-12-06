<?php
declare(strict_types=1);

require_once __DIR__ . '/_helpers.php';

$ownerContext = owner_context();
$ownerId = $ownerContext['owner_id'];
$vehicles = db_all(
    "SELECT c.id, c.brand, c.model, c.year, c.price_per_day, c.status, c.created_at,
            cat.name AS category,
            (SELECT i.file_path FROM car_images i WHERE i.car_id = c.id
              ORDER BY i.is_primary DESC, i.id LIMIT 1) AS image,
            (SELECT COUNT(*) FROM bookings b WHERE b.car_id = c.id) AS booking_count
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
                <thead><tr><th>Vehicle</th><th>Category</th><th>Daily rate</th><th>Bookings</th><th>Status</th><th>Details</th></tr></thead>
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
                        <td><a class="owner-view-link" href="<?= e(url('owner/vehicle.php?id=' . (int) $vehicle['id'])) ?>">View details</a></td>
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
