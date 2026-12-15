<?php
declare(strict_types=1);

require_once __DIR__ . '/_helpers.php';

$ownerContext = owner_context();
$ownerId = $ownerContext['owner_id'];
$canManage = $ownerContext['can_manage_bookings'];
$bookingId = (int) ($_GET['id'] ?? 0);
$b = db_one(
    "SELECT b.*, c.brand, c.model, c.plate_no, c.location, u.full_name AS renter_name, u.phone AS renter_phone, u.email AS renter_email,
            (SELECT COALESCE(SUM(p.amount), 0) FROM payments p WHERE p.booking_id = b.id AND p.status IN ('paid','refunded')) AS paid_amount,
            r.rating AS review_rating, r.comment AS review_comment
       FROM bookings b
       JOIN cars c ON c.id = b.car_id
       JOIN users u ON u.id = b.renter_id
       LEFT JOIN reviews r ON r.booking_id = b.id
      WHERE b.id = ? AND c.owner_id = ?",
    'ii',
    [$bookingId, $ownerId]
);

$ownerTitle = $b ? 'Booking #' . $bookingId : 'Booking not found';
$ownerActivePage = 'bookings';
if ($b === null) {
    http_response_code(404);
}
require __DIR__ . '/_layout_top.php';

$hidden = static fn(string $decision): string => csrf_field()
    . '<input type="hidden" name="booking_id" value="' . $bookingId . '">'
    . '<input type="hidden" name="decision" value="' . e($decision) . '">'
    . '<input type="hidden" name="back" value="' . e('owner/booking.php?id=' . $bookingId) . '">';
?>
<?php if ($b === null): ?>
    <section class="owner-panel owner-empty-table">
        <span><?= icon('calendar-days') ?></span>
        <b>Booking not found</b>
        <p>This booking does not exist or is not for one of your vehicles.</p>
        <a class="btn btn-dark" href="<?= e(url('owner/bookings.php')) ?>">Back to bookings</a>
    </section>
<?php else: ?>
    <?php $status = $b['status']; $net = (int) $b['paid_amount'] - (int) $b['refund_amount'] - (int) $b['commission']; ?>
    <div class="owner-detail-actions">
        <a class="owner-view-link" href="<?= e(url('owner/bookings.php')) ?>">&larr; All bookings</a>
        <?= booking_status_badge($status) ?>
    </div>

    <?php if (!$canManage): ?>
        <div class="owner-verification">
            <?= icon('shield-check') ?>
            <div><b>Booking actions are unavailable</b><p>Your owner account and profile must be approved before you can manage bookings.</p></div>
        </div>
    <?php endif; ?>

    <div class="owner-primary-grid">
        <section class="owner-panel">
            <div class="owner-detail-heading">
                <div>
                    <p class="owner-eyebrow"><?= e($b['plate_no']) ?></p>
                    <h2><a class="owner-table-link" href="<?= e(url('owner/vehicle.php?id=' . (int) $b['car_id'])) ?>"><?= e($b['brand'] . ' ' . $b['model']) ?></a></h2>
                    <p><?= e(date('j M Y', strtotime($b['start_date']))) ?> to <?= e(date('j M Y', strtotime($b['end_date']))) ?> · <?= (int) $b['days'] ?> day<?= (int) $b['days'] === 1 ? '' : 's' ?></p>
                </div>
                <strong><?= e(money($b['total_price'])) ?></strong>
            </div>
            <?= booking_timeline($b) ?>
            <div class="owner-detail-grid">
                <div><small>Renter</small><b><?= e($b['renter_name']) ?></b></div>
                <div><small>Phone</small><b><?= in_array($status, ['paid', 'active', 'return_requested', 'completed'], true) ? e($b['renter_phone']) : 'Shown after payment' ?></b></div>
                <div><small>Paid</small><b><?= e(money($b['paid_amount'])) ?></b></div>
                <div><small>Refunded</small><b><?= e(money($b['refund_amount'])) ?></b></div>
                <div><small>Platform fee</small><b><?= e(money($b['commission'])) ?></b></div>
                <div><small>Your net</small><b><?= e(money(max(0, $net))) ?></b></div>
            </div>
            <?php if ($b['note'] !== ''): ?><p class="owner-detail-description"><b>Renter note:</b> <?= e($b['note']) ?></p><?php endif; ?>
            <?php if ($b['return_requested_at'] !== null): ?>
                <div class="owner-detail-description">
                    <h3>Return report</h3>
                    <p><?= e($b['return_note'] !== '' ? $b['return_note'] : 'The renter did not add a note.') ?></p>
                    <?php if ((int) $b['return_issue'] === 1): ?><p class="warn-text">The renter reported a problem with the car. Support will contact you.</p><?php endif; ?>
                    <?php if ($b['owner_return_note'] !== ''): ?><p><b>Your note:</b> <?= e($b['owner_return_note']) ?></p><?php endif; ?>
                </div>
            <?php endif; ?>
            <?php if ($b['review_rating'] !== null): ?>
                <div class="owner-detail-description">
                    <h3>Renter review: <?= (int) $b['review_rating'] ?>/5</h3>
                    <p><?= e($b['review_comment'] ?: 'No comment.') ?></p>
                </div>
            <?php endif; ?>
        </section>

        <section class="owner-panel stack-sm">
            <h2 class="owner-side-title">Actions</h2>
            <?php if (!$canManage): ?>
                <p class="owner-table-note">No actions available until your profile is approved.</p>
            <?php elseif ($status === 'pending'): ?>
                <form method="post" action="<?= e(url('owner/booking_action.php')) ?>"><?= $hidden('accept') ?>
                    <button class="btn btn-accent btn-block" type="submit">Approve request</button></form>
                <form class="form" method="post" action="<?= e(url('owner/booking_action.php')) ?>"><?= $hidden('reject') ?>
                    <label>Reason for declining (optional)<input type="text" name="reason" maxlength="255"></label>
                    <button class="btn btn-ghost btn-block" type="submit">Decline request</button></form>
            <?php elseif ($status === 'paid' && $b['start_date'] <= date('Y-m-d')): ?>
                <p class="owner-table-note">Hand the car to the renter, then record it here (the renter can also confirm pick-up).</p>
                <form method="post" action="<?= e(url('owner/booking_action.php')) ?>"><?= $hidden('handover') ?>
                    <button class="btn btn-accent btn-block" type="submit">Car handed over</button></form>
            <?php elseif ($status === 'paid'): ?>
                <p class="owner-table-note">Paid. Hand the car over on <?= e(date('j M Y', strtotime($b['start_date']))) ?>.</p>
            <?php elseif ($status === 'accepted'): ?>
                <p class="owner-table-note">Waiting for the renter to pay.</p>
            <?php elseif (in_array($status, ['active', 'return_requested'], true)): ?>
                <p class="owner-table-note"><?= $status === 'return_requested' ? 'The renter says the car is back. Check it and confirm.' : 'The car is with the renter. Confirm when it is back.' ?></p>
                <form class="form" method="post" action="<?= e(url('owner/booking_action.php')) ?>"><?= $hidden('confirm_return') ?>
                    <label>Condition note (optional)<textarea name="owner_return_note" rows="3" maxlength="500" placeholder="Fuel level, mileage, condition"></textarea></label>
                    <button class="btn btn-accent btn-block" type="submit">Confirm car returned</button></form>
            <?php else: ?>
                <p class="owner-table-note">This booking is closed. No action needed.</p>
            <?php endif; ?>

            <?php if ($canManage && in_array($status, ['accepted', 'paid'], true)): ?>
                <form class="form cancel-form" method="post" action="<?= e(url('owner/booking_action.php')) ?>"
                      onsubmit="return confirm('Cancel this booking? The renter is refunded in full.');"><?= $hidden('cancel') ?>
                    <label>Reason for cancelling<input type="text" name="reason" maxlength="255" minlength="5" required></label>
                    <button class="btn btn-ghost btn-block" type="submit">Cancel booking</button>
                    <p class="owner-table-note">Owner cancellations refund the renter in full. Frequent cancellations can lead to suspension.</p>
                </form>
            <?php endif; ?>
        </section>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
