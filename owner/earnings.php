<?php
declare(strict_types=1);

require_once __DIR__ . '/_helpers.php';

$ownerContext = owner_context();
$ownerId = $ownerContext['owner_id'];
$totals = db_one(
    "SELECT COUNT(DISTINCT b.id) AS paid_rentals,
            COALESCE(SUM(p.amount - b.refund_amount), 0) AS gross,
            COALESCE(SUM(b.commission), 0) AS fees,
            COALESCE(SUM(p.amount - b.refund_amount - b.commission), 0) AS net
       FROM payments p
       JOIN bookings b ON b.id = p.booking_id
       JOIN cars c ON c.id = b.car_id
      WHERE c.owner_id = ? AND p.status = 'paid'",
    'i',
    [$ownerId]
) ?? ['paid_rentals' => 0, 'gross' => 0, 'fees' => 0, 'net' => 0];
$payments = db_all(
    "SELECT p.id, p.amount, p.method, p.reference, p.created_at,
            b.commission, b.refund_amount, b.start_date, b.end_date,
            c.id AS car_id, c.brand, c.model, u.full_name AS renter_name
       FROM payments p
       JOIN bookings b ON b.id = p.booking_id
       JOIN cars c ON c.id = b.car_id
       JOIN users u ON u.id = b.renter_id
      WHERE c.owner_id = ? AND p.status = 'paid'
      ORDER BY p.created_at DESC LIMIT 50",
    'i',
    [$ownerId]
);

$ownerTitle = 'Earnings';
$ownerActivePage = 'earnings';
require __DIR__ . '/_layout_top.php';
?>
<section class="owner-welcome">
    <div>
        <p class="owner-eyebrow">YOUR PAYOUTS</p>
        <h2>Earnings</h2>
        <p>Track paid bookings and your net rental income.</p>
    </div>
</section>

<section class="owner-stats owner-earnings-stats" aria-label="Earnings summary">
    <article class="owner-stat-card"><span class="owner-stat-icon"><?= icon('banknotes') ?></span><div><b><?= e(money($totals['gross'])) ?></b><span>Gross payments</span></div></article>
    <article class="owner-stat-card"><span class="owner-stat-icon"><?= icon('arrow-right') ?></span><div><b><?= e(money($totals['fees'])) ?></b><span>Platform fees</span></div></article>
    <article class="owner-stat-card"><span class="owner-stat-icon"><?= icon('check-circle') ?></span><div><b><?= e(money($totals['net'])) ?></b><span>Net earnings</span></div></article>
    <article class="owner-stat-card"><span class="owner-stat-icon"><?= icon('calendar-days') ?></span><div><b><?= (int) $totals['paid_rentals'] ?></b><span>Paid rentals</span></div></article>
</section>

<section class="owner-panel owner-table-panel">
    <div class="owner-panel-heading">
        <div><h2>Paid rentals</h2><p>Most recent 50 completed payments</p></div>
    </div>
    <?php if ($payments): ?>
        <div class="owner-table-scroll">
            <table class="owner-table">
                <thead><tr><th>Vehicle</th><th>Renter</th><th>Paid on</th><th>Method</th><th>Gross</th><th>Net to owner</th></tr></thead>
                <tbody>
                <?php foreach ($payments as $payment): ?>
                    <tr>
                        <td><a class="owner-table-link" href="<?= e(url('owner/vehicle.php?id=' . (int) $payment['car_id'])) ?>"><?= e($payment['brand'] . ' ' . $payment['model']) ?></a></td>
                        <td><?= e($payment['renter_name']) ?></td>
                        <td><?= e(date('j M Y', strtotime($payment['created_at']))) ?></td>
                        <td><?= e($payment['method'] ?: 'Not specified') ?></td>
                        <td><?= e(money((int) $payment['amount'] - (int) $payment['refund_amount'])) ?><?php if ((int) $payment['refund_amount'] > 0): ?><small>after <?= e(money($payment['refund_amount'])) ?> refund</small><?php endif; ?></td>
                        <td><b><?= e(money((int) $payment['amount'] - (int) $payment['refund_amount'] - (int) $payment['commission'])) ?></b></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="owner-empty-table">
            <span><?= icon('banknotes') ?></span>
            <b>No paid rentals yet</b>
            <p>Your net earnings will appear here after renters complete payment.</p>
        </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
