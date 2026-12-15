<?php
declare(strict_types=1);

require_once __DIR__ . '/../include/functions.php';

$user = require_login();
if ($user['role'] !== 'renter') {
    redirect(notifications_page_url($user));
}
$notifUser = $user;
$notifPage = 'renter/notifications.php';
$page_title = 'Notifications';
require __DIR__ . '/../include/header.php';
?>
<div class="container">
    <div class="page-head"><div><h1>Notifications</h1><p>Updates about your bookings, payments and returns.</p></div></div>
    <div style="margin:24px 0 60px"><?php require __DIR__ . '/../include/notifications_list.php'; ?></div>
</div>
<?php require __DIR__ . '/../include/footer.php'; ?>
