<?php
declare(strict_types=1);

require_once __DIR__ . '/../include/functions.php';

$user = require_login();
$bookingId = (int) ($_GET['id'] ?? 0);
$b = db_one(
    "SELECT b.*, c.brand, c.model, c.location, c.plate_no, c.pickup_address, u.full_name AS owner_name, u.phone AS owner_phone,
            (SELECT file_path FROM car_images i WHERE i.car_id = c.id ORDER BY i.is_primary DESC, i.id LIMIT 1) AS image,
            (SELECT COALESCE(SUM(p.amount), 0) FROM payments p WHERE p.booking_id = b.id AND p.status IN ('paid','refunded')) AS paid_amount,
            r.rating AS review_rating, r.comment AS review_comment
       FROM bookings b
       JOIN cars c ON c.id = b.car_id
       JOIN users u ON u.id = c.owner_id
       LEFT JOIN reviews r ON r.booking_id = b.id
      WHERE b.id = ? AND b.renter_id = ?",
    'ii',
    [$bookingId, (int) $user['id']]
);
if ($b === null) {
    flash_set('error', 'Booking not found.');
    redirect('renter/bookings.php');
}

$status = $b['status'];
$today = date('Y-m-d');
$paidNow = $status === 'paid' ? booking_paid_amount($bookingId) : 0;
$refundIfCancel = $status === 'paid' ? renter_cancel_refund($b, $paidNow) : 0;
$showContact = in_array($status, ['paid', 'active', 'return_requested'], true);

$page_title = 'Booking #' . $bookingId;
require __DIR__ . '/../include/header.php';
?>
<div class="container">
    <div class="crumbs"><a href="<?= e(url('renter/bookings.php')) ?>">My bookings</a> / Booking #<?= $bookingId ?></div>

    <div class="detail">
        <div class="stack">
            <div class="panel">
                <div class="detail-title" style="margin-top:0">
                    <div>
                        <h1><?= e($b['brand'] . ' ' . $b['model']) ?></h1>
                        <p class="specs"><?= e($b['location']) ?> · Plate <?= e($b['plate_no']) ?></p>
                    </div>
                    <?= booking_status_badge($status) ?>
                </div>
                <?= booking_timeline($b) ?>
            </div>

            <div class="panel">
                <h2>Rental details</h2>
                <div class="payment-summary">
                    <div><span>Pick-up</span><strong><?= e(date('j M Y', strtotime($b['start_date']))) ?></strong></div>
                    <div><span>Return</span><strong><?= e(date('j M Y', strtotime($b['end_date']))) ?></strong></div>
                    <div><span>Rental period</span><strong><?= (int) $b['days'] ?> <?= (int) $b['days'] === 1 ? 'day' : 'days' ?></strong></div>
                    <div><span>Owner</span><strong><?= e($b['owner_name']) ?></strong></div>
                    <?php if ($showContact && $b['pickup_address'] !== ''): ?>
                        <div><span>Pick-up address</span><strong><?= e($b['pickup_address']) ?></strong></div>
                    <?php endif; ?>
                    <?php if ($showContact): ?>
                        <div><span>Owner phone</span><strong><a href="tel:<?= e(str_replace(' ', '', $b['owner_phone'])) ?>"><?= e($b['owner_phone']) ?></a></strong></div>
                    <?php endif; ?>
                    <?php if ($b['note'] !== ''): ?><div><span>Your note</span><strong><?= e($b['note']) ?></strong></div><?php endif; ?>
                    <?php if ((int) $b['paid_amount'] > 0): ?><div><span>Paid</span><strong><?= e(money($b['paid_amount'])) ?></strong></div><?php endif; ?>
                    <?php if ((int) $b['refund_amount'] > 0): ?><div><span>Refunded</span><strong><?= e(money($b['refund_amount'])) ?></strong></div><?php endif; ?>
                    <div class="payment-total"><span>Total</span><strong><?= e(money($b['total_price'])) ?></strong></div>
                </div>
            </div>

            <?php if ($b['return_requested_at'] !== null): ?>
                <div class="panel">
                    <h2>Return report</h2>
                    <p><b>Your note:</b> <?= e($b['return_note'] !== '' ? $b['return_note'] : 'No note added.') ?></p>
                    <?php if ((int) $b['return_issue'] === 1): ?><p class="warn-text">You reported a problem with this car. Our support team has been notified.</p><?php endif; ?>
                    <?php if ($b['owner_return_note'] !== ''): ?><p style="margin-top:8px"><b>Owner's note:</b> <?= e($b['owner_return_note']) ?></p><?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if ($b['review_rating'] !== null): ?>
                <div class="panel">
                    <h2>Your review</h2>
                    <p><span class="rating"><span class="star"><?= icon('star', '', true) ?></span> <?= (int) $b['review_rating'] ?>/5</span></p>
                    <p style="margin-top:6px"><?= e($b['review_comment'] ?: 'No comment.') ?></p>
                </div>
            <?php endif; ?>
        </div>

        <aside class="panel book-card stack-sm">
            <h2>What's next</h2>
            <?php if ($status === 'pending'): ?>
                <p class="muted">The owner is reviewing your request. You will be able to pay once it is approved.</p>
            <?php elseif ($status === 'accepted'): ?>
                <p class="muted">Your request was approved. Pay to confirm the car for your dates.</p>
                <a class="btn btn-accent btn-block" href="<?= e(url('pages/pay.php?booking=' . $bookingId)) ?>">Pay now (demo)</a>
            <?php elseif ($status === 'paid'): ?>
                <p class="muted">Collect the car on <?= e(date('j M Y', strtotime($b['start_date']))) ?>. Check it with the owner, then confirm you received it.</p>
                <?php if ($today >= $b['start_date']): ?>
                    <form method="post" action="<?= e(url('renter/booking_action.php')) ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="booking_id" value="<?= $bookingId ?>">
                        <input type="hidden" name="action" value="received">
                        <button class="btn btn-accent btn-block" type="submit">I have received the car</button>
                    </form>
                <?php else: ?>
                    <p class="fine">"I have received the car" becomes available on the pick-up date.</p>
                <?php endif; ?>
            <?php elseif ($status === 'active'): ?>
                <p class="muted">Return the car to the owner by <?= e(date('j M Y', strtotime($b['end_date']))) ?> with the same fuel level, then submit the return below.</p>
                <form class="form" method="post" action="<?= e(url('renter/booking_action.php')) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="booking_id" value="<?= $bookingId ?>">
                    <input type="hidden" name="action" value="return">
                    <label>Return note (optional)
                        <textarea name="return_note" rows="3" maxlength="500" placeholder="Where and when you left the car, fuel level, anything the owner should know"></textarea>
                    </label>
                    <label class="check"><input type="checkbox" name="return_issue" value="1"><span>I want to report a problem with the car (breakdown, damage, not as described)</span></label>
                    <button class="btn btn-dark btn-block" type="submit">Return car</button>
                </form>
                <p class="fine">See the <a href="<?= e(url('pages/returns.php')) ?>">return policy</a>.</p>
            <?php elseif ($status === 'return_requested'): ?>
                <p class="muted">The owner is checking the car. The rental closes once they confirm the return.</p>
            <?php elseif ($status === 'completed' && $b['review_rating'] === null): ?>
                <p class="muted">How was your trip? Your review helps other renters.</p>
                <form class="form" method="post" action="<?= e(url('renter/booking_action.php')) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="booking_id" value="<?= $bookingId ?>">
                    <input type="hidden" name="action" value="review">
                    <label>Rating
                        <select name="rating" required>
                            <option value="">Choose</option>
                            <?php for ($r = 5; $r >= 1; $r--): ?><option value="<?= $r ?>"><?= $r ?> star<?= $r === 1 ? '' : 's' ?></option><?php endfor; ?>
                        </select>
                    </label>
                    <label>Comment (optional)
                        <textarea name="comment" rows="3" maxlength="500"></textarea>
                    </label>
                    <button class="btn btn-accent btn-block" type="submit">Submit review</button>
                </form>
            <?php elseif ($status === 'completed'): ?>
                <p class="muted">This rental is complete. Thank you for using <?= e(APP_NAME) ?>!</p>
            <?php else: ?>
                <p class="muted">This booking is closed.</p>
                <a class="btn btn-ghost btn-block" href="<?= e(url('pages/car_details.php?id=' . (int) $b['car_id'])) ?>">View car</a>
            <?php endif; ?>

            <?php if (in_array($status, ['pending', 'accepted', 'paid'], true)): ?>
                <form class="form cancel-form" method="post" action="<?= e(url('renter/booking_action.php')) ?>"
                      onsubmit="return confirm('Cancel this booking?');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="booking_id" value="<?= $bookingId ?>">
                    <input type="hidden" name="action" value="cancel">
                    <label>Reason (optional)
                        <input type="text" name="reason" maxlength="255">
                    </label>
                    <?php if ($status === 'paid'): ?>
                        <p class="fine">Refund if you cancel now: <b><?= e(money($refundIfCancel)) ?></b> of <?= e(money($paidNow)) ?>.</p>
                    <?php else: ?>
                        <p class="fine">Nothing has been charged, so cancelling is free.</p>
                    <?php endif; ?>
                    <button class="btn btn-ghost btn-block" type="submit">Cancel booking</button>
                </form>
            <?php endif; ?>

            <p class="fine">Need help? <a href="<?= e(url('pages/contact.php?booking=' . $bookingId)) ?>">Contact support</a></p>
        </aside>
    </div>
</div>
<?php require __DIR__ . '/../include/footer.php'; ?>
