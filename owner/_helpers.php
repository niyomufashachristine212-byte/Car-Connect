<?php
declare(strict_types=1);

require_once __DIR__ . '/../include/functions.php';

function owner_context(): array
{
    $user = require_role('owner');
    $ownerId = (int) $user['id'];
    $profile = db_one('SELECT approval_status FROM owner_profiles WHERE user_id = ?', 'i', [$ownerId]);
    $profileStatus = $profile['approval_status'] ?? 'pending';
    $pendingCount = db_one(
        "SELECT COUNT(*) AS total
           FROM bookings b JOIN cars c ON c.id = b.car_id
          WHERE c.owner_id = ? AND b.status = 'pending'",
        'i',
        [$ownerId]
    );
    $notifications = db_all(
        "SELECT b.id, b.start_date, c.brand, c.model, u.full_name AS renter_name
           FROM bookings b
           JOIN cars c ON c.id = b.car_id
           JOIN users u ON u.id = b.renter_id
          WHERE c.owner_id = ? AND b.status = 'pending'
          ORDER BY b.created_at DESC LIMIT 5",
        'i',
        [$ownerId]
    );

    return [
        'user' => $user,
        'owner_id' => $ownerId,
        'profile_status' => $profileStatus,
        'can_manage_bookings' => $user['status'] === 'active' && $profileStatus === 'approved',
        'pending_count' => (int) ($pendingCount['total'] ?? 0),
        'notifications' => $notifications,
    ];
}

function owner_layout_start(array $context, string $title, string $activePage): void
{
    $page_title = $title . ' · Owner Portal';
    $body_class = 'owner-dashboard';
    require __DIR__ . '/../include/header.php';

    $user = $context['user'];
    $fullName = (string) $user['full_name'];
    $firstName = explode(' ', $fullName)[0];
    $searchValue = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
    $navigation = [
        'dashboard' => ['Dashboard', 'building-office', 'dashboard.php'],
        'vehicles' => ['My vehicles', 'truck', 'vehicles.php'],
        'add_vehicle' => ['Add a car', 'photo', 'vehicle_create.php'],
        'bookings' => ['Booking requests', 'calendar-days', 'bookings.php'],
        'earnings' => ['Earnings', 'banknotes', 'earnings.php'],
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
                    <a class="<?= $activePage === $key ? 'active' : '' ?>" href="<?= e(url('owner/' . $path)) ?>" <?= $activePage === $key ? 'aria-current="page"' : '' ?>>
                        <?= icon($iconName) ?><span><?= e($label) ?></span>
                        <?php if ($key === 'bookings' && $context['pending_count'] > 0): ?><em><?= (int) $context['pending_count'] ?></em><?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </nav>

            <div class="owner-sidebar-bottom">
                <a href="<?= e(url('pages/cars.php')) ?>"><?= icon('arrow-right') ?><span>Browse marketplace</span></a>
            </div>
        </aside>

        <div class="owner-main">
            <header class="owner-topbar">
                <h1><?= e($title) ?></h1>
                <form class="owner-search" action="<?= e(url('pages/cars.php')) ?>" method="get" role="search">
                    <label class="sr-only" for="ownerSearch">Search cars</label>
                    <input id="ownerSearch" type="search" name="q" value="<?= e($searchValue) ?>" placeholder="Search cars or locations">
                    <button type="submit" aria-label="Search cars"><?= icon('magnifying-glass') ?></button>
                </form>

                <div class="owner-top-actions">
                    <div class="owner-menu">
                        <button class="owner-icon-button" type="button" aria-label="Booking notifications"
                                aria-haspopup="true" aria-expanded="false" aria-controls="ownerNotifications"
                                data-owner-menu-toggle>
                            <?= icon('calendar-days') ?>
                            <?php if ($context['pending_count'] > 0): ?><span class="owner-notification-count"><?= (int) $context['pending_count'] ?></span><?php endif; ?>
                        </button>
                        <div class="owner-popover owner-notifications" id="ownerNotifications" hidden>
                            <div class="owner-popover-heading">
                                <b>Booking notifications</b>
                                <a href="<?= e(url('owner/bookings.php?status=pending')) ?>">View all</a>
                            </div>
                            <?php if ($context['notifications']): ?>
                                <?php foreach ($context['notifications'] as $notification): ?>
                                    <a class="owner-notification-item" href="<?= e(url('owner/bookings.php?status=pending')) ?>">
                                        <span class="owner-notification-icon"><?= icon('calendar-days') ?></span>
                                        <span>
                                            <b>New booking request</b>
                                            <small><?= e($notification['brand'] . ' ' . $notification['model']) ?> · <?= e(explode(' ', $notification['renter_name'])[0]) ?></small>
                                            <small><?= e(date('j M Y', strtotime($notification['start_date']))) ?></small>
                                        </span>
                                    </a>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <p class="owner-notifications-empty">No pending booking requests.</p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="owner-menu">
                        <button class="owner-profile-button" type="button" aria-haspopup="true" aria-expanded="false"
                                aria-controls="ownerProfileMenu" data-owner-menu-toggle>
                            <span class="owner-avatar"><?= e(mb_strtoupper(mb_substr($fullName, 0, 1))) ?></span>
                            <span class="owner-profile-name"><b><?= e($firstName) ?></b><small>Car owner</small></span>
                            <?= icon('chevron-down', 'icon-xs') ?>
                        </button>
                        <div class="owner-popover owner-profile-menu" id="ownerProfileMenu" hidden>
                            <a href="<?= e(url('owner/dashboard.php')) ?>">Owner dashboard</a>
                            <a href="<?= e(url('owner/vehicles.php')) ?>">My vehicles</a>
                            <a href="<?= e(url('pages/logout.php')) ?>">Log out</a>
                        </div>
                    </div>
                </div>
            </header>
            <div class="owner-content">
    <?php
}

function owner_layout_end(): void
{
    ?>
            </div>
        </div>
    </div>
    <?php require __DIR__ . '/../include/footer.php';
}

function owner_require_active_account(array $context): void
{
    if ($context['user']['status'] !== 'active') {
        flash_set('error', 'Your owner account must be active before you can submit vehicle listings.');
        redirect('owner/dashboard.php');
    }

    if ($context['profile_status'] === 'rejected') {
        flash_set('error', 'Your owner profile was not approved. Contact Car Connect support before submitting a listing.');
        redirect('owner/dashboard.php');
    }
}
