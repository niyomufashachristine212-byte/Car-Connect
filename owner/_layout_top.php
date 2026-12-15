<?php
declare(strict_types=1);

$page_title = $ownerTitle . ' · Owner Portal';
$body_class = 'owner-dashboard';
require __DIR__ . '/../include/header.php';

$user = $ownerContext['user'];
$fullName = (string) $user['full_name'];
$firstName = explode(' ', $fullName)[0];
$searchValue = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
$navigation = [
    'dashboard' => ['Dashboard', 'building-office', 'dashboard.php'],
    'vehicles' => ['My vehicles', 'truck', 'vehicles.php'],
    'add_vehicle' => ['Add a car', 'photo', 'vehicle_create.php'],
    'bookings' => ['Booking requests', 'calendar-days', 'bookings.php'],
    'earnings' => ['Earnings', 'banknotes', 'earnings.php'],
    'profile' => ['My profile', 'user', 'profile.php'],
];
?>
<div class="owner-layout">
    <aside class="owner-sidebar">
        <a class="owner-brand" href="<?= e(url('owner/dashboard.php')) ?>">
            <img src="<?= e(url('assets/images/logo.svg')) ?>" alt="" width="40" height="40">
            <span>Car<b>Connect</b><small>OWNER PORTAL</small></span>
        </a>

        <nav class="owner-nav" aria-label="Owner dashboard">
            <?php foreach ($navigation as $key => [$label, $iconName, $path]): ?>
                <a class="<?= $ownerActivePage === $key ? 'active' : '' ?>" href="<?= e(url('owner/' . $path)) ?>" <?= $ownerActivePage === $key ? 'aria-current="page"' : '' ?>>
                    <?= icon($iconName) ?><span><?= e($label) ?></span>
                    <?php if ($key === 'bookings' && $ownerContext['pending_count'] > 0): ?><em><?= (int) $ownerContext['pending_count'] ?></em><?php endif; ?>
                </a>
            <?php endforeach; ?>
        </nav>

        <div class="owner-sidebar-bottom">
            <a href="<?= e(url('pages/cars.php')) ?>"><?= icon('arrow-right') ?><span>Browse marketplace</span></a>
        </div>
    </aside>

    <div class="owner-main">
        <header class="owner-topbar">
            <h1><?= e($ownerTitle) ?></h1>
            <form class="owner-search" action="<?= e(url('pages/cars.php')) ?>" method="get" role="search">
                <label class="sr-only" for="ownerSearch">Search cars</label>
                <input id="ownerSearch" type="search" name="q" value="<?= e($searchValue) ?>" placeholder="Search cars or locations">
                <button type="submit" aria-label="Search cars"><?= icon('magnifying-glass') ?></button>
            </form>

            <div class="owner-top-actions">
                <div class="owner-menu">
                    <button class="owner-icon-button" type="button" aria-label="Booking notifications (<?= (int) $ownerContext['pending_count'] ?> pending)"
                            aria-haspopup="true" aria-expanded="false" aria-controls="ownerNotifications"
                            data-owner-menu-toggle>
                        <?= icon('bell') ?>
                        <?php if ($ownerContext['pending_count'] > 0): ?><span class="owner-notification-count"><?= (int) $ownerContext['pending_count'] ?></span><?php endif; ?>
                    </button>
                    <div class="owner-popover owner-notifications" id="ownerNotifications" hidden>
                        <div class="owner-popover-heading">
                            <b>Booking notifications</b>
                            <a href="<?= e(url('owner/bookings.php')) ?>">View all</a>
                        </div>
                        <?php if ($ownerContext['notifications']): ?>
                            <?php foreach ($ownerContext['notifications'] as $notification): ?>
                                <a class="owner-notification-item" href="<?= e(url('owner/booking.php?id=' . (int) $notification['id'])) ?>">
                                    <span class="owner-notification-icon"><?= icon('calendar-days') ?></span>
                                    <span>
                                        <b><?= $notification['status'] === 'return_requested' ? 'Car returned – confirm return' : 'New booking request' ?></b>
                                        <small><?= e($notification['brand'] . ' ' . $notification['model']) ?> · <?= e(explode(' ', $notification['renter_name'])[0]) ?></small>
                                        <small><?= e(date('j M Y', strtotime($notification['start_date']))) ?></small>
                                    </span>
                                </a>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p class="owner-notifications-empty">Nothing needs your attention.</p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="owner-menu">
                    <button class="owner-profile-button" type="button" aria-haspopup="true" aria-expanded="false"
                            aria-controls="ownerProfileMenu" data-owner-menu-toggle>
                        <?php if (!empty($user['profile_photo'])): ?>
                            <img class="owner-avatar owner-avatar-photo" src="<?= e(url($user['profile_photo'])) ?>" alt="">
                        <?php else: ?>
                            <span class="owner-avatar"><?= e(mb_strtoupper(mb_substr($fullName, 0, 1))) ?></span>
                        <?php endif; ?>
                        <span class="owner-profile-name"><b><?= e($firstName) ?></b><small>Car owner</small></span>
                        <?= icon('chevron-down', 'icon-xs') ?>
                    </button>
                    <div class="owner-popover owner-profile-menu" id="ownerProfileMenu" hidden>
                        <a href="<?= e(url('owner/dashboard.php')) ?>">Owner dashboard</a>
                        <a href="<?= e(url('owner/vehicles.php')) ?>">My vehicles</a>
                        <a href="<?= e(url('owner/profile.php')) ?>">My profile</a>
                        <a href="<?= e(url('pages/logout.php')) ?>">Log out</a>
                    </div>
                </div>
            </div>
        </header>
        <div class="owner-content">
