<?php
declare(strict_types=1);

require_once __DIR__ . '/../include/functions.php';

$page_title = 'Cancellation, refund and return policy';
require __DIR__ . '/../include/header.php';
$late = (int) round(LATE_CANCEL_REFUND * 100);
?>
<div class="container legal">
    <div class="crumbs"><a href="<?= e(url('index.php')) ?>">Home</a> / Cancellation, refund &amp; return policy</div>
    <article class="panel legal-body">
        <h1>Cancellation, refund &amp; return policy</h1>
        <p class="legal-updated">Last updated: <?= e(date('j F Y', strtotime('2026-12-15'))) ?></p>

        <h2>How a rental works</h2>
        <ol class="legal-steps">
            <li><b>Request:</b> you choose dates and send a request. Nothing is charged.</li>
            <li><b>Approval:</b> the owner approves or declines.</li>
            <li><b>Payment:</b> you pay through <?= e(APP_NAME) ?> to confirm the car for your dates.</li>
            <li><b>Pick-up (car received):</b> on the pick-up date you check the car with the owner, then tap <em>“I have received the car”</em> in <a href="<?= e(url('renter/bookings.php')) ?>">My bookings</a>. The owner can also record the hand-over.</li>
            <li><b>Return:</b> when you give the car back, tap <em>“Return car”</em> and add a note (where you left it, fuel level, anything to report).</li>
            <li><b>Return confirmed:</b> the owner checks the car and confirms the return. The rental is complete and you can leave a review.</li>
        </ol>

        <h2>Cancellations by the renter</h2>
        <table class="legal-table">
            <thead><tr><th>When you cancel</th><th>Refund</th></tr></thead>
            <tbody>
                <tr><td>Before the owner approves, or after approval but before payment</td><td>Free: nothing has been charged</td></tr>
                <tr><td>After payment, at least <?= FREE_CANCEL_HOURS ?> hours before the pick-up date</td><td>100% of the amount paid</td></tr>
                <tr><td>After payment, less than <?= FREE_CANCEL_HOURS ?> hours before pick-up, but before you have received the car</td><td><?= $late ?>% of the amount paid</td></tr>
                <tr><td>After you have received the car</td><td>No online cancellation. Unused days are not refunded, except as described under “Problems with the car”.</td></tr>
            </tbody>
        </table>
        <p>You can cancel from the booking page in <a href="<?= e(url('renter/bookings.php')) ?>">My bookings</a>. The refund you will receive is shown before you confirm.</p>

        <h2>Cancellations by the owner or by <?= e(APP_NAME) ?></h2>
        <p>If the owner declines or cancels an approved or paid booking, or if we cancel it (for example because the listing breaks our rules), you receive a <b>100% refund</b> of anything you paid.</p>

        <h2>Returning the car</h2>
        <ul>
            <li>Return the car on the return date shown on your booking, at the place agreed with the owner.</li>
            <li>Return it with the same fuel level and reasonably clean. Remove your belongings.</li>
            <li>Walk around the car with the owner and take photos of its condition, fuel gauge and mileage.</li>
            <li>Submit the return in <a href="<?= e(url('renter/bookings.php')) ?>">My bookings</a>. If you return early, the remaining days are not refunded.</li>
            <li>Late returns without the owner's agreement may be charged at the daily rate for each extra day started.</li>
        </ul>

        <h2>Problems with the car</h2>
        <p>If the car you receive is unsafe, breaks down through no fault of yours, or is materially different from the listing (for example a different model, fewer seats, or missing documents), tell the owner and <a href="<?= e(url('pages/contact.php')) ?>">contact us</a> right away. When returning the car you can also tick <em>“report a problem”</em> so our team reviews the rental. Where the problem is confirmed we refund the unused days, or the whole rental if you could not use the car at all.</p>

        <h2>Damage</h2>
        <p>Owners must report damage through the platform within 48 hours of confirming the return, with photos. We compare them with the condition at pick-up and help both sides agree on a fair amount, in line with the <a href="<?= e(url('pages/terms.php')) ?>">terms and conditions</a>.</p>

        <h2>How refunds are paid</h2>
        <p>Refunds go back to the payment method you used, normally within 5–10 business days. During the current demo period no real money is charged, so refunds are recorded but no money moves.</p>
    </article>
</div>
<?php require __DIR__ . '/../include/footer.php'; ?>
