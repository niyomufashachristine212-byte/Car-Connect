<?php
declare(strict_types=1);

require_once __DIR__ . '/functions.php';

$page_title   = $page_title ?? 'Rent cars from trusted owners in Rwanda';
$body_class   = $body_class ?? '';
$__user       = current_user();
$__filters    = filters_from_get();
$__categories = get_categories();
$__brands     = get_brands();
$__locations  = get_locations();
$__nFilters   = active_filter_count($__filters);
$__page       = basename($_SERVER['SCRIPT_NAME'] ?? '');
$__onCarsPage = $__page === 'cars.php';
$__returnTo   = in_array($__page, ['login.php', 'register.php', 'logout.php'], true)
    ? ''
    : safe_next(ltrim((string) ($_SERVER['REQUEST_URI'] ?? ''), '/'));
$__loginUrl    = 'pages/login.php' . ($__returnTo !== '' ? '?next=' . urlencode($__returnTo) : '');
$__registerUrl = 'pages/register.php' . ($__returnTo !== '' ? '?next=' . urlencode($__returnTo) : '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($page_title) ?> · <?= e(APP_NAME) ?></title>
    <meta name="description" content="Car Connect links people who need a car with owners who have one to rent. Browse verified cars in Kigali and across Rwanda, priced in RWF.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="icon" type="image/svg+xml" href="<?= e(url('assets/images/logo.svg')) ?>">
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
</head>
<body class="<?= e($body_class) ?>">

<div class="utility-bar">
    <div class="container utility-row">
        <div class="utility-left">
            <a href="tel:<?= e(str_replace(' ', '', SUPPORT_PHONE)) ?>"><?= icon('phone') ?> <?= e(SUPPORT_PHONE) ?></a>
            <a href="mailto:<?= e(SUPPORT_EMAIL) ?>"><?= icon('envelope') ?> <?= e(SUPPORT_EMAIL) ?></a>
            <span><?= icon('map-pin') ?> Kigali, Rwanda</span>
        </div>
        <div class="utility-right">
            <span><?= icon('shield-check') ?> Verified owners</span>
            <span><?= icon('banknotes') ?> All prices in RWF</span>
        </div>
    </div>
</div>

<header class="topbar" id="topbar">
    <form class="topbar-form" id="navForm" action="<?= e(url('pages/cars.php')) ?>" method="get">
        <div class="container topbar-row">
            <a class="brand" href="<?= e(url('index.php')) ?>" aria-label="<?= e(APP_NAME) ?> home">
                <img class="brand-logo" src="<?= e(url('assets/images/logo.svg')) ?>" alt="" width="40" height="40">
                <span class="brand-name">Car<b>Connect</b></span>
            </a>

            <nav class="main-links" aria-label="Main">
                <a href="<?= e(url('index.php')) ?>" class="<?= $__page === 'index.php' ? 'active' : '' ?>">Home</a>
                <a href="<?= e(url('pages/cars.php')) ?>" class="<?= $__page === 'cars.php' ? 'active' : '' ?>">Cars</a>
                <a href="<?= e(url('index.php#how')) ?>">How it works</a>
                <a href="<?= e(url('pages/register.php?role=owner')) ?>">List your car</a>
                <a href="<?= e(url('pages/faq.php')) ?>" class="<?= $__page === 'faq.php' ? 'active' : '' ?>">Help</a>
            </nav>

            <div class="search-pill">
                <input type="search" name="q" value="<?= e($__filters['q']) ?>" placeholder="Search brand, model or city" aria-label="Search cars" autocomplete="off">
                <button type="button" class="filter-btn" id="filterToggle" aria-expanded="false" aria-controls="filterPanel">
                    <?= icon('adjustments-horizontal') ?>
                    <span>Filters</span>
                    <?php if ($__nFilters > 0): ?><em class="badge"><?= $__nFilters ?></em><?php endif; ?>
                </button>
                <button type="submit" class="search-go" aria-label="Search"><?= icon('magnifying-glass', 'icon-md') ?></button>
            </div>

            <div class="top-actions">
                <?php if ($__user): ?>
                    <?php if (!str_contains($body_class, 'owner-dashboard')) { $__notifUser = $__user; require __DIR__ . '/notification_bell.php'; } ?>
                    <div class="user-menu">
                        <button type="button" class="btn btn-dark" id="userToggle" aria-expanded="false">
                            <?php if (!empty($__user['profile_photo'])): ?>
                                <img class="avatar avatar-photo" src="<?= e(url($__user['profile_photo'])) ?>" alt="">
                            <?php else: ?>
                                <span class="avatar"><?= e(mb_strtoupper(mb_substr($__user['full_name'], 0, 1))) ?></span>
                            <?php endif; ?>
                            <span class="user-name"><?= e(explode(' ', $__user['full_name'])[0]) ?></span>
                            <?= icon('chevron-down', 'icon-xs') ?>
                        </button>
                        <div class="user-dropdown" id="userDropdown">
                            <?php if ($__user['role'] === 'admin'): ?>
                                <a href="<?= e(url('admin/dashboard.php')) ?>">Admin dashboard</a>
                            <?php elseif ($__user['role'] === 'owner'): ?>
                                <a href="<?= e(url('owner/dashboard.php')) ?>">Owner dashboard</a>
                                <a href="<?= e(url('owner/bookings.php')) ?>">Booking requests</a>
                                <a href="<?= e(url('renter/bookings.php')) ?>">My trips</a>
                                <a href="<?= e(url('owner/profile.php')) ?>">My profile</a>
                            <?php else: ?>
                                <a href="<?= e(url('renter/bookings.php')) ?>">My bookings</a>
                            <?php endif; ?>
                            <a href="<?= e(url(notifications_page_url($__user))) ?>">Notifications</a>
                            <a href="<?= e(url('pages/contact.php')) ?>">Help &amp; support</a>
                            <a href="<?= e(url('pages/logout.php')) ?>">Log out</a>
                        </div>
                    </div>
                <?php else: ?>
                    <a class="btn btn-ghost btn-sm" href="<?= e(url($__loginUrl)) ?>"><?= icon('user') ?> Login</a>
                    <a class="btn btn-dark btn-sm" href="<?= e(url($__registerUrl)) ?>">Sign up</a>
                <?php endif; ?>
                <button type="button" class="menu-btn" id="menuToggle" aria-label="Menu" aria-expanded="false" aria-controls="mobileNav"><?= icon('bars-3', 'icon-md') ?></button>
            </div>
        </div>

        <div class="mobile-nav" id="mobileNav" hidden>
            <div class="container">
                <a href="<?= e(url('index.php')) ?>">Home</a>
                <a href="<?= e(url('pages/cars.php')) ?>">Cars</a>
                <a href="<?= e(url('index.php#how')) ?>">How it works</a>
                <a href="<?= e(url('pages/register.php?role=owner')) ?>">List your car</a>
                <a href="<?= e(url('pages/faq.php')) ?>">Help</a>
                <a href="<?= e(url('pages/contact.php')) ?>">Contact</a>
            </div>
        </div>

        <!-- Categories (plain links to the filtered listing) -->
        <div class="cat-bar">
            <div class="container cat-row" id="catRow">
                <a class="cat-chip <?= ($__onCarsPage && $__filters['category'] === '') ? 'active' : '' ?>" href="<?= e(url('pages/cars.php')) ?>">All cars</a>
                <?php foreach ($__categories as $__cat): ?>
                    <a class="cat-chip <?= $__filters['category'] === $__cat['slug'] ? 'active' : '' ?>"
                       href="<?= e(url('pages/cars.php?category=' . urlencode($__cat['slug']))) ?>"><?= e($__cat['name']) ?></a>
                <?php endforeach; ?>
            </div>
        </div>
        <!-- Filter drawer -->
        <div class="filter-panel" id="filterPanel" hidden>
            <div class="container">
                <div class="filter-head">
                    <h2>Filter cars</h2>
                    <a href="<?= e(url('pages/cars.php')) ?>" class="reset">Reset all</a>
                </div>
                <div class="filter-grid">
                    <label>Category
                        <select name="category">
                            <option value="">Any</option>
                            <?php foreach ($__categories as $__cat): ?>
                                <option value="<?= e($__cat['slug']) ?>" <?= $__filters['category'] === $__cat['slug'] ? 'selected' : '' ?>><?= e($__cat['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label>Brand
                        <select name="brand">
                            <option value="">Any</option>
                            <?php foreach ($__brands as $__b): ?>
                                <option <?= $__filters['brand'] === $__b ? 'selected' : '' ?>><?= e($__b) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label>Location
                        <select name="location">
                            <option value="">Anywhere</option>
                            <?php foreach ($__locations as $__l): ?>
                                <option <?= $__filters['location'] === $__l ? 'selected' : '' ?>><?= e($__l) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label>Transmission
                        <select name="transmission">
                            <option value="">Any</option>
                            <?php foreach (['Automatic', 'Manual'] as $__t): ?>
                                <option <?= $__filters['transmission'] === $__t ? 'selected' : '' ?>><?= $__t ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label>Fuel type
                        <select name="fuel">
                            <option value="">Any</option>
                            <?php foreach (['Petrol', 'Diesel', 'Hybrid', 'Electric'] as $__t): ?>
                                <option <?= $__filters['fuel'] === $__t ? 'selected' : '' ?>><?= $__t ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label>Seats (min)
                        <select name="seats">
                            <option value="0">Any</option>
                            <?php foreach ([2, 4, 5, 7, 12] as $__s): ?>
                                <option value="<?= $__s ?>" <?= $__filters['seats'] === $__s ? 'selected' : '' ?>><?= $__s ?>+ seats</option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label>Min price / day (RWF)
                        <input type="number" name="min" min="0" step="5000" value="<?= $__filters['min'] ?: '' ?>" placeholder="e.g. 30,000">
                    </label>
                    <label>Max price / day (RWF)
                        <input type="number" name="max" min="0" step="5000" value="<?= $__filters['max'] ?: '' ?>" placeholder="e.g. 150,000">
                    </label>
                    <label>Pick-up date
                        <input type="date" name="pickup" min="<?= date('Y-m-d') ?>" value="<?= e($__filters['pickup']) ?>">
                    </label>
                    <label>Return date
                        <input type="date" name="return" min="<?= date('Y-m-d') ?>" value="<?= e($__filters['return']) ?>">
                    </label>
                    <label>Sort by
                        <select name="sort">
                            <option value="newest"     <?= $__filters['sort'] === 'newest' ? 'selected' : '' ?>>Newest</option>
                            <option value="price_asc"  <?= $__filters['sort'] === 'price_asc' ? 'selected' : '' ?>>Price: low to high</option>
                            <option value="price_desc" <?= $__filters['sort'] === 'price_desc' ? 'selected' : '' ?>>Price: high to low</option>
                            <option value="rating"     <?= $__filters['sort'] === 'rating' ? 'selected' : '' ?>>Top rated</option>
                        </select>
                    </label>
                </div>
                <div class="filter-actions">
                    <button type="button" class="btn btn-ghost" id="filterClose">Close</button>
                    <button type="submit" class="btn btn-dark">Show results</button>
                </div>
            </div>
        </div>
    </form>
</header>
<div class="filter-backdrop" id="filterBackdrop" hidden></div>

<?php $__flash = flash_get(); if ($__flash): ?>
    <div class="container flash-wrap" aria-live="polite">
        <?php foreach ($__flash as $__f): ?>
            <div class="flash flash-<?= e($__f['type']) ?>">
                <span><?= e($__f['message']) ?></span>
                <button class="flash-close" type="button" aria-label="Close notification"><?= icon('x-mark', 'icon-xs') ?></button>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<main>
