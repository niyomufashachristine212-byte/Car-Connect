<?php
declare(strict_types=1);

require_once __DIR__ . '/_helpers.php';

$adminContext = admin_context();
$statuses = ['pending', 'approved', 'rejected', 'hidden'];
$status = in_array($_GET['status'] ?? '', $statuses, true) ? (string) $_GET['status'] : '';
$ownerFilter = max(0, (int) ($_GET['owner'] ?? 0));
$cars = db_all(
    "SELECT c.id, c.brand, c.model, c.year, c.plate_no, c.price_per_day, c.location, c.status, c.is_available,
            c.is_featured, c.hero_image, c.created_at, u.full_name AS owner_name, p.approval_status AS owner_status,
            (SELECT file_path FROM car_images i WHERE i.car_id = c.id ORDER BY i.is_primary DESC, i.id LIMIT 1) AS image,
            (SELECT COUNT(*) FROM bookings b WHERE b.car_id = c.id) AS booking_count
       FROM cars c
       JOIN users u ON u.id = c.owner_id
       LEFT JOIN owner_profiles p ON p.user_id = c.owner_id
      WHERE (? = '' OR c.status = ?) AND (? = 0 OR c.owner_id = ?)
      ORDER BY FIELD(c.status, 'pending', 'approved', 'rejected', 'hidden'), c.created_at DESC",
    'ssii',
    [$status, $status, $ownerFilter, $ownerFilter]
);

$adminTitle = 'Vehicles';
$adminActivePage = 'cars';
$here = admin_here();
require __DIR__ . '/_layout_top.php';
?>
<section class="owner-welcome">
    <div>
        <p class="owner-eyebrow">LISTINGS</p>
        <h2>Vehicles</h2>
        <p>Approve new listings, hide problem listings and choose cars for the home page hero.</p>
    </div>
</section>

<section class="owner-panel owner-table-panel">
    <div class="owner-panel-heading owner-booking-heading">
        <div><h2><?= $status === '' ? 'All vehicles' : e(ucfirst($status) . ' vehicles') ?></h2><p><?= count($cars) ?> result<?= count($cars) === 1 ? '' : 's' ?><?= $ownerFilter ? ' for one owner · <a href="' . e(url('admin/cars.php')) . '">clear</a>' : '' ?></p></div>
        <form class="owner-filter-form" method="get">
            <?php if ($ownerFilter): ?><input type="hidden" name="owner" value="<?= $ownerFilter ?>"><?php endif; ?>
            <label class="sr-only" for="carStatus">Filter</label>
            <select id="carStatus" name="status" onchange="this.form.submit()">
                <option value="">All statuses</option>
                <?php foreach ($statuses as $s): ?><option value="<?= $s ?>" <?= $status === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach; ?>
            </select>
        </form>
    </div>
    <?php if ($cars): ?>
        <div class="owner-table-scroll">
            <table class="owner-table">
                <thead><tr><th>Vehicle</th><th>Owner</th><th>Rate / location</th><th>Bookings</th><th>Listing</th><th>Actions</th></tr></thead>
                <tbody>
                <?php foreach ($cars as $c): ?>
                    <tr>
                        <td><div class="owner-vehicle"><?= car_image($c, 'owner-vehicle-image') ?><span><a class="owner-table-link" href="<?= e(url('admin/car.php?id=' . (int) $c['id'])) ?>"><b><?= e($c['brand'] . ' ' . $c['model']) ?></b></a><small><?= (int) $c['year'] ?> · <?= e($c['plate_no']) ?></small></span></div></td>
                        <td><?= e($c['owner_name']) ?><small>Owner <?= e($c['owner_status'] ?? 'unknown') ?></small></td>
                        <td><?= e(money($c['price_per_day'])) ?><small><?= e($c['location']) ?></small></td>
                        <td><?= (int) $c['booking_count'] ?></td>
                        <td>
                            <span class="owner-listing-status owner-listing-<?= e($c['status']) ?>"><?= e($c['status']) ?></span>
                            <?php if ((int) $c['is_available'] === 0): ?><small>Owner set unavailable</small><?php endif; ?>
                            <?php if ((int) $c['is_featured'] === 1): ?><small>Featured on home page</small><?php endif; ?>
                        </td>
                        <td><div class="owner-request-actions">
                            <?php if ($c['status'] !== 'approved'): ?><?= admin_button('car_approve', (int) $c['id'], $here, 'Approve', 'btn-accent') ?><?php endif; ?>
                            <?php if ($c['status'] === 'pending'): ?><?= admin_button('car_reject', (int) $c['id'], $here, 'Reject') ?><?php endif; ?>
                            <?php if ($c['status'] === 'approved'): ?><?= admin_button('car_hide', (int) $c['id'], $here, 'Hide', 'btn-ghost', 'Hide this listing from renters?') ?><?php endif; ?>
                            <?php if ($c['status'] === 'approved' && !empty($c['hero_image'])): ?>
                                <?= admin_button('car_feature', (int) $c['id'], $here, (int) $c['is_featured'] === 1 ? 'Unfeature' : 'Feature') ?>
                            <?php endif; ?>
                        </div></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="owner-empty-table"><span><?= icon('truck') ?></span><b>No vehicles found</b></div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
