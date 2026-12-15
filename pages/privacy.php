<?php
declare(strict_types=1);

require_once __DIR__ . '/../include/functions.php';

$page_title = 'Privacy policy';
require __DIR__ . '/../include/header.php';
?>
<div class="container legal">
    <div class="crumbs"><a href="<?= e(url('index.php')) ?>">Home</a> / Privacy policy</div>
    <article class="panel legal-body">
        <h1>Privacy policy</h1>
        <p class="legal-updated">Last updated: <?= e(date('j F Y', strtotime('2026-12-15'))) ?></p>

        <p>This policy explains what personal data <?= e(APP_NAME) ?> collects, why, and the rights you have. We process personal data in line with Rwanda's Law N° 058/2021 relating to the protection of personal data and privacy.</p>

        <h2>1. Data we collect</h2>
        <ul>
            <li><b>Account data:</b> your name, e-mail address, phone number, password (stored only as a secure hash) and, if you add one, a profile photo.</li>
            <li><b>Owner verification data:</b> identification type and number and a photo of your national ID or passport. These are stored outside the public website and are visible only to you and our administrators.</li>
            <li><b>Listing data:</b> vehicle details, plate number, photos, price and location.</li>
            <li><b>Booking and payment data:</b> dates, notes, return reports, payments, refunds and reviews.</li>
            <li><b>Messages</b> you send us through the contact form.</li>
            <li><b>Technical data:</b> a session cookie needed to keep you logged in. Favourite cars are saved only in your own browser.</li>
        </ul>

        <h2>2. Why we use it</h2>
        <ul>
            <li>To create and secure your account and let you book or list vehicles (performance of our contract with you).</li>
            <li>To verify owners and listings and prevent fraud (legitimate interest and legal obligations).</li>
            <li>To process payments, refunds and payouts and keep financial records (legal obligation).</li>
            <li>To answer support requests and resolve disputes.</li>
        </ul>
        <p>We do not sell your personal data and we do not use it for third-party advertising.</p>

        <h2>3. Who can see it</h2>
        <ul>
            <li>Renters see an owner's first name and listing. After a booking is paid, the renter and the owner can see each other's full name and phone number so they can arrange pick-up and return.</li>
            <li>Our administrators can see account, verification and booking data to run the platform.</li>
            <li>Payment providers, hosting providers and authorities when the law requires it.</li>
        </ul>

        <h2>4. How long we keep it</h2>
        <p>We keep account data while your account is open. Booking and payment records are kept for as long as Rwandan accounting and tax law requires. Identification images are deleted when you replace them or when your account is closed, unless we need them for an open dispute.</p>

        <h2>5. Security</h2>
        <p>Passwords are hashed, forms are protected against cross-site request forgery, uploaded files are checked and renamed, and identification documents are stored outside the public web folder.</p>

        <h2>6. Your rights</h2>
        <p>You can ask to access, correct, or delete your personal data, object to its processing, or ask for a copy. Owners can update most details in their profile. For any other request, <a href="<?= e(url('pages/contact.php')) ?>">contact us</a>. You may also complain to the National Cyber Security Authority (NCSA), Rwanda's data protection supervisory authority.</p>

        <h2>Contact</h2>
        <p><?= e(APP_NAME) ?>, KG 7 Ave, Kigali, Rwanda · <a href="mailto:<?= e(SUPPORT_EMAIL) ?>"><?= e(SUPPORT_EMAIL) ?></a></p>
    </article>
</div>
<?php require __DIR__ . '/../include/footer.php'; ?>
