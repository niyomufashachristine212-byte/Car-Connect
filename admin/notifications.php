<?php
declare(strict_types=1);

require_once __DIR__ . '/_helpers.php';

$adminContext = admin_context();
$notifUser = $adminContext['user'];
$notifPage = 'admin/notifications.php';
$adminTitle = 'Notifications';
$adminActivePage = 'notifications';
require __DIR__ . '/_layout_top.php';
?>
<section class="owner-welcome">
    <div>
        <p class="owner-eyebrow">ACTIVITY</p>
        <h2>Notifications</h2>
        <p>New owners and vehicles to review, reported problems, cancellations and messages.</p>
    </div>
</section>
<?php require __DIR__ . '/../include/notifications_list.php'; ?>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
