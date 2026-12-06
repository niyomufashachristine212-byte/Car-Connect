<?php
declare(strict_types=1);

require_once __DIR__ . '/../include/functions.php';

$user = require_role('owner');
$ownerId = (int) $user['id'];
$profile = db_one('SELECT approval_status FROM owner_profiles WHERE user_id = ?', 'i', [$ownerId]);
$profileStatus = $profile['approval_status'] ?? 'pending';
$canManageBookings = $user['status'] === 'active' && $profileStatus === 'approved';

$stats = db_one(
    "SELECT COUNT(DISTINCT c.id) AS vehicle_count,
            COUNT(DISTINCT CASE WHEN b.status = 'pending' THEN b.id END) AS pending_count,
            COUNT(DISTINCT CASE WHEN b.status IN ('accepted','paid','active') THEN b.id END) AS confirmed_count,
            COALESCE(SUM(CASE WHEN b.status IN ('paid','active','completed')
                              THEN b.total_price - b.commission ELSE 0 END), 0) AS earnings
       FROM cars c LEFT JOIN bookings b ON b.car_id = c.id
      WHERE c.owner_id = ?",
    'i',
    [$ownerId]
) ?? ['vehicle_count' => 0, 'pending_count' => 0, 'confirmed_count' => 0, 'earnings' => 0];

$vehicles = db_all(
    "SELECT c.id, c.brand, c.model, c.year, c.price_per_day, c.status, cat.name AS category,
            (SELECT i.file_path FROM car_images i WHERE i.car_id = c.id
              ORDER BY i.is_primary DESC, i.id LIMIT 1) AS image
       FROM cars c JOIN categories cat ON cat.id = c.category_id
      WHERE c.owner_id = ? ORDER BY c.created_at DESC LIMIT 6",
    'i',
    [$ownerId]
);

$requests = db_all(
    "SELECT b.id, b.start_date, b.end_date, b.days, b.total_price, b.status, b.note, b.created_at,
            c.brand, c.model, c.location, u.full_name AS renter_name
       FROM bookings b
       JOIN cars c ON c.id = b.car_id
       JOIN users u ON u.id = b.renter_id
      WHERE c.owner_id = ? ORDER BY b.created_at DESC LIMIT 8",
    'i',
    [$ownerId]
);

$pendingPreview = db_all(
    "SELECT b.id, b.start_date, c.brand, c.model, u.full_name AS renter_name
       FROM bookings b
       JOIN cars c ON c.id = b.car_id
       JOIN users u ON u.id = b.renter_id
      WHERE c.owner_id = ? AND b.status = 'pending'
      ORDER BY b.created_at DESC LIMIT 3",
    'i',
    [$ownerId]
);

$monthlyEarnings = [];
$monthStart = date('Y-m-01', strtotime(date('Y-m-01') . ' -5 months'));
for ($offset = 0; $offset < 6; $offset++) {
    $monthKey = date('Y-m', strtotime($monthStart . ' +' . $offset . ' months'));
    $monthlyEarnings[$monthKey] = [
        'label' => date('M', strtotime($monthKey . '-01')),
        'amount' => 0,
    ];
}
$earningRows = db_all(
    "SELECT DATE_FORMAT(p.created_at, '%Y-%m') AS month_key,
            SUM(p.amount - b.commission) AS earnings
       FROM payments p
       JOIN bookings b ON b.id = p.booking_id
       JOIN cars c ON c.id = b.car_id
      WHERE c.owner_id = ? AND p.status = 'paid'
        AND p.created_at >= DATE_FORMAT(DATE_SUB(CURRENT_DATE, INTERVAL 5 MONTH), '%Y-%m-01')
      GROUP BY month_key ORDER BY month_key",
    'i',
    [$ownerId]
);
foreach ($earningRows as $row) {
    if (isset($monthlyEarnings[$row['month_key']])) {
        $monthlyEarnings[$row['month_key']]['amount'] = (int) $row['earnings'];
    }
}

$chartMaximum = max(1, max(array_column($monthlyEarnings, 'amount')));
$chartPoints = [];
$pointIndex = 0;
foreach ($monthlyEarnings as $month) {
    $chartPoints[] = [
        'x' => 24 + ($pointIndex * 110),
        'y' => 134 - (int) round(($month['amount'] / $chartMaximum) * 100),
    ];
    $pointIndex++;
}
$chartPolyline = implode(' ', array_map(
    static fn(array $point): string => $point['x'] . ',' . $point['y'],
    $chartPoints
));

$page_title = 'Owner dashboard';
$body_class = 'owner-dashboard';
require __DIR__ . '/../include/header.php';
?>
<div class="owner-layout">
    <aside class="owner-sidebar">
        <a class="owner-brand" href="<?= e(url('owner/dashboard.php')) ?>">
            <img src="<?= e(url('assets/images/logo.svg')) ?>" alt="" width="40" height="40">
            <span>Car<b>Connect</b><small>OWNER PORTAL</small></span>
        </a>

        <nav class="owner-nav" aria-label="Owner dashboard">
            <a class="active" href="#overview"><?= icon('building-office') ?><span>Dashboard</span></a>
            <a href="#requests"><?= icon('calendar-days') ?><span>Booking requests</span><em><?= (int) $stats['pending_count'] ?></em></a>
            <a href="#vehicles"><?= icon('truck') ?><span>My vehicles</span></a>
            <a href="#earnings"><?= icon('banknotes') ?><span>Earnings</span></a>
        </nav>

        <div class="owner-sidebar-bottom">
            <a href="<?= e(url('pages/cars.php')) ?>"><?= icon('arrow-right') ?><span>Browse marketplace</span></a>
            <a href="<?= e(url('pages/logout.php')) ?>"><?= icon('key') ?><span>Log out</span></a>
        </div>
    </aside>

    <div class="owner-main">
        <header class="owner-topbar">
            <h1>Dashboard</h1>
            <div class="owner-account">
                <span class="owner-avatar"><?= e(mb_strtoupper(mb_substr($user['full_name'], 0, 1))) ?></span>
                <span><b><?= e(explode(' ', $user['full_name'])[0]) ?></b><small>Car owner</small></span>
            </div>
        </header>

        <div class="owner-content">
            <section class="owner-welcome" id="overview">
                <div>
                    <p class="owner-eyebrow">YOUR OWNER SPACE</p>
                    <h2>Welcome back, <?= e(explode(' ', $user['full_name'])[0]) ?></h2>
                    <p>Here is what is happening with your cars and rental requests.</p>
                </div>
                <a class="btn btn-dark" href="<?= e(url('pages/cars.php')) ?>">Browse cars</a>
            </section>

            <?php if (!$canManageBookings): ?>
                <div class="owner-verification">
                    <?= icon('shield-check') ?>
                    <div>
                        <b><?= $profileStatus === 'rejected' ? 'Owner verification needs attention' : 'Owner verification is pending' ?></b>
                        <p><?= $profileStatus === 'rejected'
                            ? 'Contact Car Connect support to resolve your owner profile before managing booking requests.'
                            : 'Booking approvals will be available after your owner account and profile are approved.' ?></p>
                    </div>
                </div>
            <?php endif; ?>

            <section class="owner-stats" aria-label="Owner activity summary">
                <article class="owner-stat-card">
                    <span class="owner-stat-icon"><?= icon('truck') ?></span>
                    <div><b><?= (int) $stats['vehicle_count'] ?></b><span>My vehicles</span></div>
                </article>
                <article class="owner-stat-card">
                    <span class="owner-stat-icon"><?= icon('calendar-days') ?></span>
                    <div><b><?= (int) $stats['pending_count'] ?></b><span>Requests to review</span></div>
                </article>
                <article class="owner-stat-card">
                    <span class="owner-stat-icon"><?= icon('check-circle') ?></span>
                    <div><b><?= (int) $stats['confirmed_count'] ?></b><span>Confirmed rentals</span></div>
                </article>
                <article class="owner-stat-card">
                    <span class="owner-stat-icon"><?= icon('banknotes') ?></span>
                    <div><b><?= e(money($stats['earnings'])) ?></b><span>Net earnings</span></div>
                </article>
            </section>

            <div class="owner-primary-grid">
                <section class="owner-panel owner-earnings-panel" id="earnings">
                    <div class="owner-panel-heading">
                        <div><h2>Rental earnings</h2><p>Your net earnings over the last six months</p></div>
                        <span class="owner-legend"><i></i> Earnings</span>
                    </div>
                    <svg class="owner-chart" viewBox="0 0 600 160" role="img" aria-label="Net rental earnings over the last six months">
                        <line x1="20" y1="34" x2="580" y2="34"></line>
                        <line x1="20" y1="67" x2="580" y2="67"></line>
                        <line x1="20" y1="100" x2="580" y2="100"></line>
                        <line x1="20" y1="134" x2="580" y2="134"></line>
                        <polyline points="<?= e($chartPolyline) ?>"></polyline>
                        <?php foreach ($chartPoints as $point): ?>
                            <circle cx="<?= (int) $point['x'] ?>" cy="<?= (int) $point['y'] ?>" r="4"></circle>
                        <?php endforeach; ?>
                    </svg>
                    <div class="owner-chart-labels">
                        <?php foreach ($monthlyEarnings as $month): ?><span><?= e($month['label']) ?></span><?php endforeach; ?>
                    </div>
                    <?php if ((int) $stats['earnings'] === 0): ?>
                        <p class="owner-chart-empty">Paid rentals will appear here as you earn.</p>
                    <?php endif; ?>
                </section>

                <section class="owner-panel owner-pending-panel">
                    <div class="owner-panel-heading">
                        <div><h2>Pending requests</h2><p>Bookings waiting for your response</p></div>
                        <a class="owner-view-link" href="#requests">Review</a>
                    </div>
                    <?php if ($pendingPreview): ?>
                        <div class="owner-pending-list">
                            <?php foreach ($pendingPreview as $request): ?>
                                <div class="owner-pending-item">
                                    <span class="owner-pending-icon"><?= icon('calendar-days') ?></span>
                                    <div>
                                        <b><?= e($request['brand'] . ' ' . $request['model']) ?></b>
                                        <small><?= e(explode(' ', $request['renter_name'])[0]) ?> · <?= e(date('j M', strtotime($request['start_date']))) ?></small>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="owner-empty-small">
                            <span><?= icon('check-circle') ?></span>
                            <b>All caught up</b>
                            <p>New booking requests will appear here.</p>
                        </div>
                    <?php endif; ?>
                </section>
            </div>

            <section class="owner-panel owner-table-panel" id="requests">
                <div class="owner-panel-heading">
                    <div><h2>Recent booking requests</h2><p>Review and respond to renters</p></div>
                </div>
                <?php if ($requests): ?>
                    <div class="owner-table-scroll">
                        <table class="owner-table">
                            <thead><tr><th>Car</th><th>Renter</th><th>Dates</th><th>Total</th><th>Status</th><th>Action</th></tr></thead>
                            <tbody>
                            <?php foreach ($requests as $request): ?>
                                <tr>
                                    <td><b><?= e($request['brand'] . ' ' . $request['model']) ?></b><small><?= e($request['location']) ?></small></td>
                                    <td><?= e($request['renter_name']) ?></td>
                                    <td><?= e(date('j M', strtotime($request['start_date']))) ?> – <?= e(date('j M Y', strtotime($request['end_date']))) ?></td>
                                    <td><b><?= e(money($request['total_price'])) ?></b></td>
                                    <td><span class="status status-<?= e($request['status']) ?>"><?= e($request['status']) ?></span></td>
                                    <td>
                                        <?php if ($request['status'] === 'pending' && $canManageBookings): ?>
                                            <div class="owner-request-actions">
                                                <form method="post" action="<?= e(url('owner/booking_action.php')) ?>">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="booking_id" value="<?= (int) $request['id'] ?>">
                                                    <input type="hidden" name="decision" value="accept">
                                                    <button class="btn btn-accent btn-sm" type="submit">Approve</button>
                                                </form>
                                                <form method="post" action="<?= e(url('owner/booking_action.php')) ?>">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="booking_id" value="<?= (int) $request['id'] ?>">
                                                    <input type="hidden" name="decision" value="reject">
                                                    <button class="btn btn-ghost btn-sm" type="submit">Decline</button>
                                                </form>
                                            </div>
                                        <?php elseif ($request['status'] === 'accepted'): ?>
                                            <span class="owner-table-note">Awaiting payment</span>
                                        <?php else: ?>
                                            <span class="owner-table-note">No action</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="owner-empty-table">
                        <span><?= icon('calendar-days') ?></span>
                        <b>No booking requests yet</b>
                        <p>Requests from renters will show up here.</p>
                    </div>
                <?php endif; ?>
            </section>

            <section class="owner-panel owner-table-panel" id="vehicles">
                <div class="owner-panel-heading">
                    <div><h2>My vehicles</h2><p>Track your current listings</p></div>
                </div>
                <?php if ($vehicles): ?>
                    <div class="owner-table-scroll">
                        <table class="owner-table">
                            <thead><tr><th>Vehicle</th><th>Category</th><th>Daily rate</th><th>Listing status</th></tr></thead>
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
                                    <td><span class="owner-listing-status owner-listing-<?= e($vehicle['status']) ?>"><?= e($vehicle['status']) ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="owner-empty-table">
                        <span><?= icon('truck') ?></span>
                        <b>No vehicles listed yet</b>
                        <p>Your vehicles will appear here after they are added to Car Connect.</p>
                    </div>
                <?php endif; ?>
            </section>
        </div>
    </div>
</div>
<?php require __DIR__ . '/../include/footer.php'; ?>
