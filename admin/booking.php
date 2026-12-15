<?php
declare(strict_types=1);

require_once __DIR__ . '/_helpers.php';

$adminContext = admin_context();
$bookingId = (int) ($_GET['id'] ?? 0);
$b = db_one(
    "SELECT b.*, c.brand, c.model, c.plate_no,
            r.full_name AS renter_name, r.email AS renter_email, r.phone AS renter_phone,
            o.full_name AS owner_name, o.email AS owner_email, o.phone AS owner_phone,
            rv.rating AS review_rating, rv.comment AS review_comment
       FROM bookings b
       JOIN cars c ON c.id = b.car_id
       JOIN users r ON r.id = b.renter_id
       JOIN users o ON o.id = c.owner_id
       LEFT JOIN reviews rv ON rv.booking_id = b.id
      WHERE b.id = ?",
    'i',
    [$bookingId]
);
if ($b === null) {
    flash_set('error', 'Booking not found.');
    redirect('admin/bookings.php');
}
$payments = db_all('SELECT id, amount, method, reference, status, created_at FROM payments WHERE booking_id = ? ORDER BY id', 'i', [$bookingId]);
$paid = booking_paid_amount($bookingId);

$adminTitle = 'Booking #' . $bookingId;
$adminActivePage = 'bookings';
$here = 'admin/booking.php?id=' . $bookingId;
require __DIR__ . '/_layout_top.php';
$status = $b['status'];
?>
<div class="owner-detail-actions">
    <a class="owner-view-link" href="<?= e(url('admin/bookings.php')) ?>">&larr; All bookings</a>
    <?= booking_status_badge($status) ?>
</div>

<div class="owner-primary-grid">
    <section class="owner-panel">
        <div class="owner-detail-heading">
            <div>
                <p class="owner-eyebrow"><?= e($b['plate_no']) ?></p>
                <h2><a class="owner-table-link" href="<?= e(url('admin/car.php?id=' . (int) $b['car_id'])) ?>"><?= e($b['brand'] . ' ' . $b['model']) ?></a></h2>
                <p><?= e(date('j M Y', strtotime($b['start_date']))) ?> to <?= e(date('j M Y', strtotime($b['end_date']))) ?> · <?= (int) $b['days'] ?> day<?= (int) $b['days'] === 1 ? '' : 's' ?></p>
            </div>
            <strong><?= e(money($b['total_price'])) ?></strong>
        </div>
        <?= booking_timeline($b) ?>
        <div class="owner-detail-grid">
            <div><small>Renter</small><b><?= e($b['renter_name']) ?></b><small><?= e($b['renter_email']) ?> · <?= e($b['renter_phone']) ?></small></div>
            <div><small>Owner</small><b><?= e($b['owner_name']) ?></b><small><?= e($b['owner_email']) ?> · <?= e($b['owner_phone']) ?></small></div>
            <div><small>Commission</small><b><?= e(money($b['commission'])) ?></b></div>
            <div><small>Paid (not refunded)</small><b><?= e(money($paid)) ?></b></div>
            <div><small>Refunded</small><b><?= e(money($b['refund_amount'])) ?></b></div>
            <div><small>Cancelled by</small><b><?= e($b['cancelled_by'] ?? '—') ?></b></div>
        </div>
        <?php if ($b['note'] !== ''): ?><p class="owner-detail-description"><b>Renter note:</b> <?= e($b['note']) ?></p><?php endif; ?>
        <?php if ($b['return_requested_at'] !== null || $b['owner_return_note'] !== ''): ?>
            <div class="owner-detail-description">
                <h3>Return</h3>
                <p><b>Renter:</b> <?= e($b['return_note'] !== '' ? $b['return_note'] : 'No note.') ?></p>
                <p><b>Owner:</b> <?= e($b['owner_return_note'] !== '' ? $b['owner_return_note'] : 'No note.') ?></p>
                <?php if ((int) $b['return_issue'] === 1): ?><p class="warn-text">The renter reported a problem. Contact both parties, then mark it resolved.</p><?php endif; ?>
            </div>
        <?php endif; ?>
        <?php if ($b['review_rating'] !== null): ?>
            <div class="owner-detail-description"><h3>Review: <?= (int) $b['review_rating'] ?>/5</h3><p><?= e($b['review_comment'] ?: 'No comment.') ?></p></div>
        <?php endif; ?>

        <h3 class="owner-side-title" style="margin-top:20px">Payments</h3>
        <?php if ($payments): ?>
            <div class="owner-table-scroll">
                <table class="owner-table">
                    <thead><tr><th>Reference</th><th>Method</th><th>Amount</th><th>Status</th><th>Date</th></tr></thead>
                    <tbody>
                    <?php foreach ($payments as $p): ?>
                        <tr><td><?= e($p['reference']) ?></td><td><?= e($p['method']) ?></td><td><?= e(money($p['amount'])) ?></td>
                            <td><span class="status status-<?= e($p['status']) ?>"><?= e($p['status']) ?></span></td>
                            <td><?= e(date('j M Y H:i', strtotime($p['created_at']))) ?></td></tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p class="owner-table-note">No payments recorded.</p>
        <?php endif; ?>
    </section>

    <section class="owner-panel stack-sm">
        <h2 class="owner-side-title">Support actions</h2>
        <?php if (in_array($status, ['pending', 'accepted', 'paid'], true)): ?>
            <form class="form" method="post" action="<?= e(url('admin/action.php')) ?>" onsubmit="return confirm('Cancel this booking?');">
                <?= admin_action_fields('booking_cancel', $bookingId, $here) ?>
                <label>Reason<input type="text" name="reason" maxlength="255" minlength="5" required></label>
                <?php if ($paid > 0): ?>
                    <label>Refund to renter (RWF, max <?= e(number_format($paid)) ?>)<input type="number" name="refund" min="0" max="<?= $paid ?>" value="<?= $paid ?>"></label>
                <?php endif; ?>
                <button class="btn btn-ghost btn-block" type="submit">Cancel booking</button>
            </form>
        <?php endif; ?>
        <?php if (in_array($status, ['active', 'return_requested'], true)): ?>
            <form class="form" method="post" action="<?= e(url('admin/action.php')) ?>">
                <?= admin_action_fields('booking_complete', $bookingId, $here) ?>
                <label>Note (optional)<input type="text" name="note" maxlength="400"></label>
                <button class="btn btn-accent btn-block" type="submit">Close rental as returned</button>
            </form>
        <?php endif; ?>
        <?php if ((int) $b['return_issue'] === 1): ?>
            <?= admin_button('issue_resolve', $bookingId, $here, 'Mark problem resolved', 'btn-dark') ?>
        <?php endif; ?>
        <?php if (!in_array($status, ['pending', 'accepted', 'paid', 'active', 'return_requested'], true) && (int) $b['return_issue'] === 0): ?>
            <p class="owner-table-note">This booking is closed. No action needed.</p>
        <?php endif; ?>
    </section>
</div>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
