<?php
declare(strict_types=1);

require_once __DIR__ . '/_helpers.php';

$ownerContext = owner_context();
$notifUser = $ownerContext['user'];
$notifPage = 'owner/notifications.php';
$ownerTitle = 'Notifications';
$ownerActivePage = 'notifications';
require __DIR__ . '/_layout_top.php';
?>
<section class="owner-welcome">
    <div>
        <p class="owner-eyebrow">ACTIVITY</p>
        <h2>Notifications</h2>
        <p>Booking requests, payments, returns, reviews and account updates.</p>
    </div>
</section>
<?php require __DIR__ . '/../include/notifications_list.php'; ?>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
