<?php
declare(strict_types=1);

$page_title = $adminTitle . ' · Admin';
$body_class = 'owner-dashboard admin-portal';
require __DIR__ . '/../include/header.php';

$user = $adminContext['user'];
$counts = $adminContext['counts'];
$navigation = [
    'dashboard' => ['Dashboard', 'building-office', 'dashboard.php', 0],
    'owners' => ['Owner approvals', 'check-badge', 'owners.php', $counts['owners']],
    'cars' => ['Vehicles', 'truck', 'cars.php', $counts['cars']],
    'bookings' => ['Bookings', 'calendar-days', 'bookings.php', $counts['issues']],
    'payments' => ['Payments', 'banknotes', 'payments.php', 0],
    'users' => ['Users', 'users', 'users.php', 0],
    'categories' => ['Categories', 'adjustments-horizontal', 'categories.php', 0],
    'messages' => ['Messages', 'envelope', 'messages.php', $counts['messages']],
];
$attention = $counts['owners'] + $counts['cars'] + $counts['issues'] + $counts['messages'];
?>
<div class="owner-layout">
    <aside class="owner-sidebar">
        <a class="owner-brand" href="<?= e(url('admin/dashboard.php')) ?>">
            <img src="<?= e(url('assets/images/logo.svg')) ?>" alt="" width="40" height="40">
            <span>Car<b>Connect</b><small>ADMIN PORTAL</small></span>
        </a>
        <nav class="owner-nav" aria-label="Admin">
            <?php foreach ($navigation as $key => [$label, $iconName, $path, $badge]): ?>
                <a class="<?= $adminActivePage === $key ? 'active' : '' ?>" href="<?= e(url('admin/' . $path)) ?>" <?= $adminActivePage === $key ? 'aria-current="page"' : '' ?>>
                    <?= icon($iconName) ?><span><?= e($label) ?></span>
                    <?php if ($badge > 0): ?><em><?= (int) $badge ?></em><?php endif; ?>
                </a>
            <?php endforeach; ?>
        </nav>
        <div class="owner-sidebar-bottom">
            <a href="<?= e(url('index.php')) ?>"><?= icon('arrow-right') ?><span>View website</span></a>
        </div>
    </aside>

    <div class="owner-main">
        <header class="owner-topbar">
            <h1><?= e($adminTitle) ?></h1>
            <form class="owner-search" action="<?= e(url('admin/users.php')) ?>" method="get" role="search">
                <label class="sr-only" for="adminSearch">Search users</label>
                <input id="adminSearch" type="search" name="q" value="<?= e(is_string($_GET['q'] ?? null) ? $_GET['q'] : '') ?>" placeholder="Search users by name, e-mail or phone">
                <button type="submit" aria-label="Search users"><?= icon('magnifying-glass') ?></button>
            </form>
            <div class="owner-top-actions">
                <a class="owner-icon-button" href="<?= e(url('admin/dashboard.php')) ?>" aria-label="Items needing attention (<?= $attention ?>)">
                    <?= icon('bell') ?>
                    <?php if ($attention > 0): ?><span class="owner-notification-count"><?= $attention ?></span><?php endif; ?>
                </a>
                <div class="owner-menu">
                    <button class="owner-profile-button" type="button" aria-haspopup="true" aria-expanded="false"
                            aria-controls="adminProfileMenu" data-owner-menu-toggle>
                        <span class="owner-avatar"><?= e(mb_strtoupper(mb_substr((string) $user['full_name'], 0, 1))) ?></span>
                        <span class="owner-profile-name"><b><?= e(explode(' ', (string) $user['full_name'])[0]) ?></b><small>Administrator</small></span>
                        <?= icon('chevron-down', 'icon-xs') ?>
                    </button>
                    <div class="owner-popover owner-profile-menu" id="adminProfileMenu" hidden>
                        <a href="<?= e(url('admin/dashboard.php')) ?>">Admin dashboard</a>
                        <a href="<?= e(url('index.php')) ?>">View website</a>
                        <a href="<?= e(url('pages/logout.php')) ?>">Log out</a>
                    </div>
                </div>
            </div>
        </header>
        <div class="owner-content">
