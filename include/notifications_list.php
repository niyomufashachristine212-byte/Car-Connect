<?php
declare(strict_types=1);
/** Full notifications list. Needs $notifUser and $notifPage (the app-relative page path). */
$__nFilter = ($_GET['show'] ?? '') === 'unread' ? 'unread' : 'all';
$__nRows = db_all(
    'SELECT * FROM notifications WHERE user_id = ? AND (? = 0 OR is_read = 0) ORDER BY id DESC LIMIT 200',
    'ii',
    [(int) $notifUser['id'], $__nFilter === 'unread' ? 1 : 0]
);
$__nUnread = notifications_unread_count((int) $notifUser['id']);
$__nBack = $notifPage . ($__nFilter === 'unread' ? '?show=unread' : '');
$__nForm = static function (string $action, int $id, string $label, string $class) use ($__nBack): string {
    return '<form method="post" action="' . e(url('pages/notification_action.php')) . '">' . csrf_field()
        . '<input type="hidden" name="action" value="' . e($action) . '"><input type="hidden" name="id" value="' . $id . '">'
        . '<input type="hidden" name="back" value="' . e($__nBack) . '">'
        . '<button class="' . e($class) . '" type="submit">' . e($label) . '</button></form>';
};
?>
<section class="notif-page">
    <div class="notif-toolbar">
        <nav class="notif-tabs" aria-label="Filter notifications">
            <a class="<?= $__nFilter === 'all' ? 'active' : '' ?>" href="<?= e(url($notifPage)) ?>">All</a>
            <a class="<?= $__nFilter === 'unread' ? 'active' : '' ?>" href="<?= e(url($notifPage . '?show=unread')) ?>">Unread<?= $__nUnread > 0 ? ' (' . $__nUnread . ')' : '' ?></a>
        </nav>
        <div class="notif-bulk">
            <?php if ($__nUnread > 0): ?><?= $__nForm('read_all', 0, 'Mark all as read', 'btn btn-ghost btn-sm') ?><?php endif; ?>
            <?= $__nForm('clear_read', 0, 'Clear read', 'btn btn-ghost btn-sm') ?>
        </div>
    </div>

    <?php if ($__nRows): ?>
        <ul class="notif-full-list">
            <?php foreach ($__nRows as $__n): ?>
                <li class="notif-row <?= (int) $__n['is_read'] === 0 ? 'is-unread' : '' ?>">
                    <span class="owner-notification-icon notif-icon notif-<?= e($__n['type']) ?>"><?= icon(notification_icon($__n['type'])) ?></span>
                    <a class="notif-row-text" href="<?= e(url('pages/notification_action.php?action=open&id=' . (int) $__n['id'])) ?>">
                        <b><?= e($__n['title']) ?></b>
                        <?php if ($__n['body'] !== ''): ?><span><?= e($__n['body']) ?></span><?php endif; ?>
                        <small><?= e(time_ago($__n['created_at'])) ?> · <?= e(date('j M Y, H:i', strtotime($__n['created_at']))) ?></small>
                    </a>
                    <div class="notif-row-actions">
                        <?= (int) $__n['is_read'] === 0
                            ? $__nForm('read', (int) $__n['id'], 'Mark read', 'owner-action-link')
                            : $__nForm('unread', (int) $__n['id'], 'Mark unread', 'owner-action-link') ?>
                        <?= $__nForm('delete', (int) $__n['id'], 'Delete', 'owner-action-link notif-delete') ?>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php else: ?>
        <div class="empty notif-empty">
            <div class="empty-ico"><?= icon('bell') ?></div>
            <h2><?= $__nFilter === 'unread' ? 'No unread notifications' : 'No notifications yet' ?></h2>
            <p>Booking updates, payments, returns and account news will appear here.</p>
        </div>
    <?php endif; ?>
</section>
