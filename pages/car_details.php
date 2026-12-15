<?php
declare(strict_types=1);

require_once __DIR__ . '/../include/functions.php';

$id  = (int) ($_GET['id'] ?? 0);
$car = $id > 0 ? car_find($id) : null;

if ($car === null) {
    http_response_code(404);
    $page_title = 'Car not found';
    require __DIR__ . '/../include/header.php';
    echo '<div class="container"><div class="empty" style="margin-top:40px">'. '<div class="empty-ico">' . icon('truck') . '</div>'
        . '<h2>This car is not available</h2><p>It may have been removed or is awaiting approval.</p>'
        . '<a class="btn btn-dark" href="' . e(url('pages/cars.php')) . '">Browse cars</a></div></div>';
    require __DIR__ . '/../include/footer.php';
    exit;
}

$user    = current_user();
$reviews = db_all(
    "SELECT r.rating, r.comment, r.created_at, u.full_name
       FROM reviews r JOIN bookings b ON b.id = r.booking_id JOIN users u ON u.id = b.renter_id
      WHERE b.car_id = ? ORDER BY r.id DESC LIMIT 10",
    'i',
    [$id]
);
$related = db_all(
    "SELECT c.*, cat.name AS category,
            (SELECT ROUND(AVG(r.rating),1) FROM reviews r JOIN bookings b ON b.id = r.booking_id WHERE b.car_id = c.id) AS rating,
            (SELECT COUNT(*) FROM reviews r JOIN bookings b ON b.id = r.booking_id WHERE b.car_id = c.id) AS reviews,
            (SELECT file_path FROM car_images i WHERE i.car_id = c.id ORDER BY i.is_primary DESC, i.id LIMIT 1) AS image
       FROM cars c JOIN categories cat ON cat.id = c.category_id
      WHERE c.status = 'approved' AND c.is_available = 1 AND c.category_id = ? AND c.id <> ? ORDER BY c.id DESC LIMIT 3",
    'ii',
    [(int) $car['category_id'], $id]
);

$page_title = $car['brand'] . ' ' . $car['model'] . ' for rent in ' . $car['location'];
$isOwnCar   = $user && (int) $user['id'] === (int) $car['owner_id'];

require __DIR__ . '/../include/header.php';
?>
<div class="container">
    <div class="crumbs">
        <a href="<?= e(url('index.php')) ?>">Home</a> / <a href="<?= e(url('pages/cars.php')) ?>">Cars</a> /
        <a href="<?= e(url('pages/cars.php?category=' . urlencode($car['category_slug']))) ?>"><?= e($car['category']) ?></a> /
        <?= e($car['brand'] . ' ' . $car['model']) ?>
    </div>

    <div class="detail">
        <div class="stack">
            <div class="panel detail-hero"><?= car_image($car) ?></div>

            <div class="panel">
                <div class="detail-title" style="margin-top:0">
                    <div>
                        <h1><?= e($car['brand'] . ' ' . $car['model']) ?></h1>
                        <p class="specs with-ico" style="font-size:.92rem"><?= icon('map-pin', '', true) ?> <?= e($car['location']) ?></p>
                    </div>
                    <?= rating_badge($car['rating'], (int) $car['reviews']) ?>
                </div>
                <div class="car-spec-table-wrap">
                    <table class="car-spec-table">
                        <caption>Vehicle specifications</caption>
                        <tbody>
                            <tr><th scope="row">Brand</th><td><?= e($car['brand']) ?></td></tr>
                            <tr><th scope="row">Model</th><td><?= e($car['model']) ?></td></tr>
                            <tr><th scope="row">Price per day</th><td><?= e(money($car['price_per_day'])) ?></td></tr>
                            <tr><th scope="row">Seats</th><td><?= (int) $car['seats'] ?> seats</td></tr>
                            <tr><th scope="row">Transmission</th><td><?= e($car['transmission']) ?></td></tr>
                            <tr><th scope="row">Fuel type</th><td><?= e($car['fuel']) ?></td></tr>
                            <tr><th scope="row">Year</th><td><?= e($car['year']) ?></td></tr>
                            <?php if ($car['exterior_color'] !== ''): ?><tr><th scope="row">Colour</th><td><?= e($car['exterior_color']) ?></td></tr><?php endif; ?>
                            <?php if ($car['engine'] !== ''): ?><tr><th scope="row">Engine</th><td><?= e($car['engine']) ?></td></tr><?php endif; ?>
                            <?php if ($car['doors'] !== null): ?><tr><th scope="row">Doors</th><td><?= (int) $car['doors'] ?></td></tr><?php endif; ?>
                            <?php if ($car['mileage_km'] !== null): ?><tr><th scope="row">Mileage</th><td><?= e(number_format((int) $car['mileage_km'])) ?> km</td></tr><?php endif; ?>
                            <tr><th scope="row">Insurance</th><td><?= e(insurance_label($car['insurance'])) ?></td></tr>
                            <tr><th scope="row">Minimum rental</th><td><?= (int) $car['min_days'] ?> day<?= (int) $car['min_days'] === 1 ? '' : 's' ?></td></tr>
                            <tr><th scope="row">Category</th><td><?= e($car['category']) ?></td></tr>
                            <tr><th scope="row">Location</th><td><?= e($car['location']) ?></td></tr>
                            <tr><th scope="row">Owner</th><td><?= e(explode(' ', $car['owner_name'])[0]) ?></td></tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <?php $featureLabels = car_feature_labels((string) $car['features']); ?>
            <?php if ($featureLabels): ?>
                <div class="panel">
                    <h2>Features &amp; equipment</h2>
                    <ul class="feature-list">
                        <?php foreach ($featureLabels as $label): ?><li><?= icon('check-circle') ?> <?= e($label) ?></li><?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <div class="panel">
                <h2>About this car</h2>
                <p style="color:#4d4a42"><?= nl2br(e($car['description'] ?: 'The owner has not added a description yet.')) ?></p>
            </div>

            <div class="panel">
                <h2>Reviews (<?= (int) $car['reviews'] ?>)</h2>
                <?php if (!$reviews): ?>
                    <p style="color:var(--muted)">No reviews yet. Be the first to rent this car.</p>
                <?php endif; ?>
                <?php foreach ($reviews as $r): ?>
                    <div class="review">
                        <b><?= e(explode(' ', $r['full_name'])[0]) ?></b>
                        <span class="rating" style="margin-left:8px"><span class="star"><?= icon('star', '', true) ?></span> <?= (int) $r['rating'] ?></span>
                        <small> · <?= e(date('j M Y', strtotime($r['created_at']))) ?></small>
                        <p style="margin-top:4px;color:#4d4a42"><?= e($r['comment']) ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <aside class="panel book-card">
            <div class="book-price"><?= e(money($car['price_per_day'])) ?> <small>/ day</small></div>
            <?php if ((int) $car['min_days'] > 1): ?><p class="fine" style="text-align:left;margin-top:6px">Minimum rental: <?= (int) $car['min_days'] ?> days</p><?php endif; ?>

            <?php if ($isOwnCar): ?>
                <p class="fine" style="margin-top:18px">This is your own listing.</p>
            <?php elseif ($user && $user['role'] === 'admin'): ?>
                <p class="fine" style="margin-top:18px">Admins cannot book cars.</p>
            <?php else: ?>
                <form class="form" id="bookForm" method="post" action="<?= e(url('pages/book.php')) ?>"
                      data-price="<?= (int) $car['price_per_day'] ?>" data-commission="<?= COMMISSION_RATE ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="car_id" value="<?= (int) $car['id'] ?>">
                    <div class="row-2">
                        <label>Pick-up
                            <input type="date" name="start_date" min="<?= date('Y-m-d') ?>" required>
                        </label>
                        <label>Return
                            <input type="date" name="end_date" min="<?= date('Y-m-d') ?>" required>
                        </label>
                    </div>
                    <label>Note to owner (optional)
                        <input type="text" name="note" maxlength="200" placeholder="Pick-up time, trip plans…">
                    </label>
                    <div class="total-box" id="totalBox" hidden>
                        <div><span>Rental period</span><span id="tDays"></span></div>
                        <div><span>Platform fee (included)</span><span id="tFee"></span></div>
                        <div class="grand"><span>Total</span><span id="tTotal"></span></div>
                        <div style="display:none"><span id="tSub"></span></div>
                    </div>
                    <label class="check">
                        <input type="checkbox" name="agree" value="1" required>
                        <span>I agree to the <a href="<?= e(url('pages/terms.php')) ?>" target="_blank">rental terms</a> and the <a href="<?= e(url('pages/returns.php')) ?>" target="_blank">cancellation &amp; return policy</a>.</span>
                    </label>
                    <button type="submit" class="btn btn-accent btn-lg btn-block">
                        <?= $user ? 'Request to book' : 'Log in to book' ?>
                    </button>
                    <p class="fine">You won't be charged yet. The owner reviews every request.</p>
                </form>
            <?php endif; ?>
        </aside>
    </div>

    <?php if ($related): ?>
        <div class="section-head" style="margin-top:20px"><div><h2>More <?= e($car['category']) ?> cars</h2></div></div>
        <div class="car-grid">
            <?php foreach ($related as $c) { echo car_card($c); } ?>
        </div>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/../include/footer.php'; ?>
