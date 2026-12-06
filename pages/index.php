<?php
declare(strict_types=1);

require_once __DIR__ . '/../include/functions.php';

$page_title = 'Rent a car from people you trust';
$body_class = 'home';

$stats = db_one(
    "SELECT (SELECT COUNT(*) FROM cars WHERE status = 'approved' AND is_available = 1) AS cars,
            (SELECT COUNT(DISTINCT owner_id) FROM cars WHERE status = 'approved' AND is_available = 1) AS owners,
            (SELECT COUNT(*) FROM bookings WHERE status = 'completed') AS trips,
            (SELECT ROUND(AVG(rating), 1) FROM reviews) AS rating,
            (SELECT MIN(price_per_day) FROM cars WHERE status = 'approved' AND is_available = 1) AS from_price"
) ?? ['cars' => 0, 'owners' => 0, 'trips' => 0, 'rating' => null, 'from_price' => 0];

$featured   = cars_search(['q' => '', 'category' => '', 'brand' => '', 'location' => '', 'pickup' => '', 'return' => '',
                           'transmission' => '', 'fuel' => '', 'min' => 0, 'max' => 0, 'seats' => 0, 'sort' => 'rating'], 8);
$heroCars   = get_hero_cars();

require __DIR__ . '/../include/header.php';
?>

<section class="hero">
    <div class="container">
        <div class="hero-card">
            <?php foreach ($heroCars as $i => $heroCar): ?>
                <img class="hero-bg-car<?= $i === 0 ? ' is-active' : '' ?>" data-hero-slide="<?= (int) $i ?>"
                     src="<?= e(url($heroCar['hero_image'])) ?>" alt="<?= e($heroCar['brand'] . ' ' . $heroCar['model']) ?>"
                     aria-hidden="<?= $i === 0 ? 'false' : 'true' ?>">
            <?php endforeach; ?>
            <div class="hero-copy">
                <h1>Rent the right car from <span>people you trust.</span></h1>
                <p class="hero-lead">Car Connect links travellers and locals who need a car with verified owners who have one to share. Pick a car, choose your dates and hit the road — all in RWF.</p>
                <div class="hero-cta">
                    <a class="btn btn-accent btn-lg" href="<?= e(url('pages/cars.php')) ?>">Browse cars</a>
                    <a class="btn btn-ghost btn-lg" href="<?= e(url('pages/register.php?role=owner')) ?>">Earn with your car</a>
                </div>
                <div class="hero-trust">
                    <div class="faces" aria-hidden="true">
                        <span>E</span><span>D</span><span>J</span><span>G</span>
                    </div>
                    <div><?= (int) $stats['trips'] > 0 ? (int) $stats['trips'] . ' trips completed' : 'Be among our first renters' ?><?= $stats['rating'] ? ' · ' . e($stats['rating']) . '/5 average rating' : '' ?></div>
                </div>
            </div>

            <?php foreach ($heroCars as $i => $heroCar): ?>
                <a class="float-card fc-2<?= $i === 0 ? ' is-active' : '' ?>" data-hero-slide="<?= (int) $i ?>"
                   href="<?= e(url('pages/car_details.php?id=' . (int) $heroCar['id'])) ?>"
                   aria-hidden="<?= $i === 0 ? 'false' : 'true' ?>" tabindex="<?= $i === 0 ? '0' : '-1' ?>">
                    <span class="fc-ico"><?= icon('banknotes') ?></span>
                    <div><small><?= e($heroCar['brand'] . ' ' . $heroCar['model'] . ' · ' . $heroCar['location']) ?></small><b><?= e(money($heroCar['price_per_day'])) ?> / day</b></div>
                    <?= icon('arrow-right', 'fc-go') ?>
                </a>
            <?php endforeach; ?>
        </div>

        <div class="hero-search-wrap">
            <form class="hero-search" action="<?= e(url('pages/cars.php')) ?>" method="get">
                <label>Pick-up location
                    <select name="location">
                        <option value="">Anywhere in Rwanda</option>
                        <?php foreach ($__locations as $l): ?><option><?= e($l) ?></option><?php endforeach; ?>
                    </select>
                </label>
                <label>Pick-up date
                    <input type="date" name="pickup" min="<?= date('Y-m-d') ?>">
                </label>
                <label>Return date
                    <input type="date" name="return" min="<?= date('Y-m-d') ?>">
                </label>
                <label>Car type
                    <select name="category">
                        <option value="">All types</option>
                        <?php foreach ($__categories as $cat): ?><option value="<?= e($cat['slug']) ?>"><?= e($cat['name']) ?></option><?php endforeach; ?>
                    </select>
                </label>
                <button class="btn btn-accent btn-lg" type="submit">Search cars</button>
            </form>

            <div class="stats">
                <div class="stat"><span class="stat-ico"><?= icon('key') ?></span><div><b><?= (int) $stats['cars'] ?></b><span>Cars available</span></div></div>
                <div class="stat"><span class="stat-ico"><?= icon('users') ?></span><div><b><?= (int) $stats['owners'] ?></b><span>Trusted owners</span></div></div>
                <div class="stat"><span class="stat-ico"><?= icon('flag') ?></span><div><b><?= (int) $stats['trips'] ?></b><span>Trips completed</span></div></div>
                <div class="stat"><span class="stat-ico"><?= icon('star') ?></span><div><b><?= $stats['rating'] ? e($stats['rating']) . '/5' : '—' ?></b><span>Average rating</span></div></div>
            </div>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-head">
            <div><h2>Browse by category</h2><p>From city hatchbacks to 4x4s for the national parks.</p></div>
            <a class="link-more" href="<?= e(url('pages/cars.php')) ?>">View all cars</a>
        </div>
        <div class="cat-grid">
            <?php foreach ($__categories as $cat): ?>
                <a class="cat-card" href="<?= e(url('pages/cars.php?category=' . urlencode($cat['slug']))) ?>">
                    <?= car_image(['image' => $cat['image'], 'brand' => $cat['name'], 'model' => 'cars', 'color' => '#9aa3ad']) ?>
                    <h3><?= e($cat['name']) ?></h3>
                    <small><?= (int) $cat['total'] ?> <?= (int) $cat['total'] === 1 ? 'car' : 'cars' ?></small>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-head">
            <div><h2>Top-rated cars</h2><p>Hand-picked favourites from our community of owners.</p></div>
            <a class="link-more" href="<?= e(url('pages/cars.php?sort=rating')) ?>">See more</a>
        </div>
        <div class="car-grid">
            <?php foreach ($featured as $c) { echo car_card($c); } ?>
        </div>
    </div>
</section>

<section class="section" id="how">
    <div class="container">
        <div class="section-head"><div><h2>How Car Connect works</h2><p>Three simple steps from search to steering wheel.</p></div></div>
        <div class="steps">
            <div class="step"><span class="step-number">1</span><h3>Find your car</h3><p>Search by brand, city, category or price, and check availability for your dates.</p></div>
            <div class="step"><span class="step-number">2</span><h3>Request to book</h3><p>Pick your pick-up and return dates. The owner reviews and confirms your request.</p></div>
            <div class="step"><span class="step-number">3</span><h3>Pick up and drive</h3><p>Meet the owner, check the car together and enjoy the ride. Leave a review afterwards.</p></div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/../include/footer.php'; ?>
