<?php
declare(strict_types=1);

require_once __DIR__ . '/../include/functions.php';

$page_title = 'Terms and conditions';
require __DIR__ . '/../include/header.php';
$fee = (int) round(COMMISSION_RATE * 100);
?>
<div class="container legal">
    <div class="crumbs"><a href="<?= e(url('index.php')) ?>">Home</a> / Terms and conditions</div>
    <article class="panel legal-body">
        <h1>Terms and conditions</h1>
        <p class="legal-updated">Last updated: <?= e(date('j F Y', strtotime('2026-12-15'))) ?></p>

        <p>These terms govern your use of <?= e(APP_NAME) ?> (“we”, “us”, “the platform”), an online marketplace in Rwanda that connects people who want to rent a vehicle (“renters”) with people who offer their vehicle for rent (“owners”). By creating an account or using the platform you agree to these terms, our <a href="<?= e(url('pages/privacy.php')) ?>">privacy policy</a> and our <a href="<?= e(url('pages/returns.php')) ?>">cancellation, refund and return policy</a>.</p>

        <h2>1. Our role</h2>
        <p><?= e(APP_NAME) ?> provides the website through which renters and owners find each other, agree on a rental and pay. The rental contract for the vehicle is between the renter and the owner. We are not the owner of the vehicles listed, but we verify owners and listings, hold payments, and help resolve disputes.</p>

        <h2>2. Accounts</h2>
        <ul>
            <li>You must be at least 18 years old and give accurate, up-to-date information.</li>
            <li>You are responsible for keeping your password secret and for all activity on your account.</li>
            <li>One person may hold one account. Accounts cannot be transferred.</li>
            <li>We may suspend or close accounts that break these terms, provide false information or put other users at risk.</li>
        </ul>

        <h2>3. Renters</h2>
        <ul>
            <li>You must hold a valid driving licence for the category of vehicle you rent and show it to the owner at pick-up, together with a national ID or passport.</li>
            <li>Only you, and drivers the owner agrees to, may drive the vehicle.</li>
            <li>Use the vehicle lawfully and with care. Do not use it for racing, off-road driving (unless it is a 4x4 listed for that use), carrying goods for hire, sub-letting, or leaving Rwanda without the owner's written permission.</li>
            <li>You pay for fuel, parking, tolls and traffic fines incurred during the rental. Return the vehicle with the same fuel level it had at pick-up.</li>
            <li>Return the vehicle on time, at the agreed place, in the condition you received it, apart from normal wear. Late returns may be charged at the daily rate for each extra day started.</li>
            <li>Report any accident, breakdown, theft or damage to the owner and to us immediately, and to the police where the law requires it.</li>
        </ul>

        <h2>4. Owners</h2>
        <ul>
            <li>Owner accounts and every listing are reviewed by us before they become visible to renters. You must provide a valid national ID or passport.</li>
            <li>You must own the vehicle or be authorised to rent it out, and it must be roadworthy, registered, insured as required by Rwandan law and have a valid technical inspection certificate.</li>
            <li>Listings must be accurate: photos, model, year, seats, transmission, fuel type, location and price must match the vehicle handed over.</li>
            <li>Respond to booking requests promptly. Once you approve a request and the renter pays, you must make the vehicle available on the agreed dates. Cancellations by owners give the renter a full refund and repeated cancellations can lead to suspension.</li>
            <li>Hand the vehicle over clean, with enough fuel to reach a filling station, and record the hand-over. Check the vehicle and confirm the return in your dashboard when it comes back.</li>
        </ul>

        <h2>5. Prices, payment and fees</h2>
        <ul>
            <li>All prices are in Rwandan francs (RWF). The total shown when you request a booking is the daily price multiplied by the number of rental days; a same-day rental counts as one day.</li>
            <li>Payment is made through the platform only after the owner approves the request. Do not pay owners outside the platform: we cannot protect payments made elsewhere.</li>
            <li>The platform keeps a service fee of <?= $fee ?>% of each paid booking. The rest is paid out to the owner after the rental.</li>
            <li>Checkout is currently in demonstration mode and no real money is charged.</li>
        </ul>

        <h2>6. Cancellations, refunds and returns</h2>
        <p>Cancellations, refunds and the vehicle return process follow our <a href="<?= e(url('pages/returns.php')) ?>">cancellation, refund and return policy</a>, which forms part of these terms.</p>

        <h2>7. Damage, insurance and liability</h2>
        <ul>
            <li>The renter is responsible for loss of or damage to the vehicle during the rental that is not covered by the owner's insurance, unless it was caused by a defect the renter could not have known about.</li>
            <li>Owners must tell renters about any insurance excess before pick-up. Damage claims must be raised through the platform within 48 hours of the return being confirmed, with photos.</li>
            <li>To the extent the law allows, <?= e(APP_NAME) ?> is not liable for indirect losses or for the acts of renters or owners. Nothing in these terms limits liability that cannot be limited under Rwandan law.</li>
        </ul>

        <h2>8. Reviews and content</h2>
        <p>Reviews must be honest and based on a real rental. We may remove content that is false, offensive, discriminatory or that shares personal information.</p>

        <h2>9. Disputes</h2>
        <p>If something goes wrong, contact the other party first, then <a href="<?= e(url('pages/contact.php')) ?>">contact us</a>. We will review the booking history, messages and photos and decide on refunds fairly. These terms are governed by the laws of the Republic of Rwanda and the courts of Kigali have jurisdiction.</p>

        <h2>10. Changes</h2>
        <p>We may update these terms. We will show the date of the latest version on this page, and material changes will apply only to bookings made after the change.</p>

        <h2>Contact</h2>
        <p><?= e(APP_NAME) ?>, KG 7 Ave, Kigali, Rwanda · <a href="mailto:<?= e(SUPPORT_EMAIL) ?>"><?= e(SUPPORT_EMAIL) ?></a> · <?= e(SUPPORT_PHONE) ?></p>
    </article>
</div>
<?php require __DIR__ . '/../include/footer.php'; ?>
