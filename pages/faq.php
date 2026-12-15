<?php
declare(strict_types=1);

require_once __DIR__ . '/../include/functions.php';

$page_title = 'Frequently asked questions';
require __DIR__ . '/../include/header.php';
$faqs = [
    'Renting a car' => [
        ['How do I book a car?', 'Open a car, choose your pick-up and return dates and send a request. The owner approves or declines it, and once approved you pay to confirm.'],
        ['When am I charged?', 'Only after the owner approves your request and you complete payment. Sending a request is free.'],
        ['What do I need at pick-up?', 'A valid driving licence and your national ID or passport. Check the car with the owner, then confirm in My bookings that you received it.'],
        ['How do I return the car?', 'Hand the car back to the owner, then open the booking in My bookings and tap “Return car”. The owner confirms the return and the rental is complete.'],
        ['Can I cancel?', 'Yes. Cancelling is free before payment. After payment you get a full refund up to ' . FREE_CANCEL_HOURS . ' hours before pick-up, and ' . (int) round(LATE_CANCEL_REFUND * 100) . '% after that, until you receive the car.'],
        ['Who pays for fuel?', 'The renter. Return the car with the same fuel level you received it with.'],
    ],
    'Listing your car' => [
        ['How do I list my car?', 'Create an account and choose “I own a car”. Add your ID in your profile, then add your car with photos. We review both before your car is visible to renters.'],
        ['How much does it cost?', 'Listing is free. ' . APP_NAME . ' keeps ' . (int) round(COMMISSION_RATE * 100) . '% of each paid booking as a service fee.'],
        ['Can I pause my listing?', 'Yes. In My vehicles, set the car as unavailable. Existing bookings are not affected.'],
        ['What if the renter damages my car?', 'Note the condition when you confirm the return and report damage to us within 48 hours with photos.'],
    ],
];
?>
<div class="container legal">
    <div class="crumbs"><a href="<?= e(url('index.php')) ?>">Home</a> / FAQ</div>
    <article class="panel legal-body">
        <h1>Frequently asked questions</h1>
        <?php foreach ($faqs as $group => $items): ?>
            <h2><?= e($group) ?></h2>
            <?php foreach ($items as [$q, $a]): ?>
                <details class="faq"><summary><?= e($q) ?></summary><p><?= e($a) ?></p></details>
            <?php endforeach; ?>
        <?php endforeach; ?>
        <p style="margin-top:24px">Still have a question? <a href="<?= e(url('pages/contact.php')) ?>">Contact us</a>.</p>
    </article>
</div>
<?php require __DIR__ . '/../include/footer.php'; ?>
