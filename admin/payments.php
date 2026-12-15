<?php
declare(strict_types=1);

require_once __DIR__ . '/_helpers.php';

$adminContext = admin_context();
$payments = db_all(
    "SELECT p.id, p.booking_id, p.amount, p.method, p.reference, p.status, p.created_at,
            b.commission, b.refund_amount, c.brand, c.model, r.full_name AS renter_name, o.full_name AS owner_name
       FROM payments p
       JOIN bookings b ON b.id = p.booking_id
       JOIN cars c ON c.id = b.car_id
       JOIN users r ON r.id = b.renter_id
       JOIN users o ON o.id = c.owner_id
      ORDER BY p.created_at DESC LIMIT 300"
);
$byOwner = db_all(
    "SELECT o.full_name, COUNT(*) AS rentals,
            SUM(p.amount - b.refund_amount) AS gross, SUM(b.commission) AS commission,
            SUM(p.amount - b.refund_amount - b.commission) AS net
       FROM payments p
       JOIN bookings b ON b.id = p.booking_id
       JOIN cars c ON c.id = b.car_id
       JOIN users o ON o.id = c.owner_id
      WHERE p.status = 'paid'
      GROUP BY o.id, o.full_name ORDER BY net DESC"
);

$adminTitle = 'Payments';
$adminActivePage = 'payments';
require __DIR__ . '/_layout_top.php';
?>
<section class="owner-welcome">
    <div>
        <p class="owner-eyebrow">FINANCE</p>
        <h2>Payments &amp; payouts</h2>
        <p>Checkout is in demo mode: no real money moves. Figures show what would be collected and paid out.</p>
    </div>
</section>

<section class="owner-panel owner-table-panel">
    <div class="owner-panel-heading"><div><h2>Owner payouts</h2><p>Net amount owed to each owner after commission and refunds</p></div></div>
    <?php if ($byOwner): ?>
        <div class="owner-table-scroll">
            <table class="owner-table">
                <thead><tr><th>Owner</th><th>Paid rentals</th><th>Gross</th><th>Commission</th><th>Net payout</th></tr></thead>
                <tbody>
                <?php foreach ($byOwner as $row): ?>
                    <tr><td><b><?= e($row['full_name']) ?></b></td><td><?= (int) $row['rentals'] ?></td><td><?= e(money($row['gross'])) ?></td>
                        <td><?= e(money($row['commission'])) ?></td><td><b><?= e(money($row['net'])) ?></b></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="owner-empty-small"><span><?= icon('banknotes') ?></span><b>No paid rentals yet</b></div>
    <?php endif; ?>
</section>

<section class="owner-panel owner-table-panel">
    <div class="owner-panel-heading"><div><h2>All payments</h2><p>Latest 300</p></div></div>
    <?php if ($payments): ?>
        <div class="owner-table-scroll">
            <table class="owner-table">
                <thead><tr><th>Reference</th><th>Booking</th><th>Renter → owner</th><th>Amount</th><th>Refunded</th><th>Status</th><th>Date</th></tr></thead>
                <tbody>
                <?php foreach ($payments as $p): ?>
                    <tr>
                        <td><?= e($p['reference']) ?><small><?= e($p['method']) ?></small></td>
                        <td><a class="owner-table-link" href="<?= e(url('admin/booking.php?id=' . (int) $p['booking_id'])) ?>">#<?= (int) $p['booking_id'] ?></a><small><?= e($p['brand'] . ' ' . $p['model']) ?></small></td>
                        <td><?= e($p['renter_name']) ?><small>to <?= e($p['owner_name']) ?></small></td>
                        <td><?= e(money($p['amount'])) ?></td>
                        <td><?= (int) $p['refund_amount'] > 0 ? e(money($p['refund_amount'])) : '—' ?></td>
                        <td><span class="status status-<?= e($p['status']) ?>"><?= e($p['status']) ?></span></td>
                        <td><?= e(date('j M Y', strtotime($p['created_at']))) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="owner-empty-small"><span><?= icon('banknotes') ?></span><b>No payments yet</b></div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
