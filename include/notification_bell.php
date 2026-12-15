<?php
declare(strict_types=1);
/**
 * Notification bell + popover for the top navigation bar. Needs $__notifUser (the signed-in user).
 * The popover sits inside the site's search form in the public header, so it uses links only (no nested forms).
 */
$__notifCount = notifications_unread_count((int) $__notifUser['id']);
$__notifItems = notifications_recent((int) $__notifUser['id'], 6);
$__notifBack = safe_next(ltrim(substr((string) ($_SERVER['REQUEST_URI'] ?? ''), strlen(APP_URL)), '/'));
?>
<div class="owner-menu notif-menu">
    <button class="owner-icon-button notif-button" type="button"
            aria-label="Notifications (<?= $__notifCount ?> unread)" aria-haspopup="true" aria-expanded="false"
            aria-controls="notifPopover" data-owner-menu-toggle>
        <?= icon('bell') ?>
        <?php if ($__notifCount > 0): ?><span class="owner-notification-count"><?= $__notifCount > 99 ? '99+' : $__notifCount ?></span><?php endif; ?>
    </button>
    <div class="owner-popover notif-popover" id="notifPopover" hidden>
        <div class="owner-popover-heading">
            <b>Notifications<?= $__notifCount > 0 ? ' · ' . $__notifCount . ' new' : '' ?></b>
            <?php if ($__notifCount > 0): ?>
                <a href="<?= e(url('pages/notification_action.php?action=read_all&csrf=' . urlencode(csrf_token()) . '&back=' . urlencode($__notifBack))) ?>">Mark all as read</a>
            <?php endif; ?>
        </div>
        <?php if ($__notifItems): ?>
            <div class="notif-list">
                <?php foreach ($__notifItems as $__n): ?>
                    <a class="owner-notification-item notif-item <?= (int) $__n['is_read'] === 0 ? 'is-unread' : '' ?>"
                       href="<?= e(url('pages/notification_action.php?action=open&id=' . (int) $__n['id'])) ?>">
                        <span class="owner-notification-icon notif-icon notif-<?= e($__n['type']) ?>"><?= icon(notification_icon($__n['type'])) ?></span>
                        <span>
                            <b><?= e($__n['title']) ?></b>
                            <?php if ($__n['body'] !== ''): ?><small><?= e($__n['body']) ?></small><?php endif; ?>
                            <small class="notif-time"><?= e(time_ago($__n['created_at'])) ?></small>
                        </span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="owner-notifications-empty">You have no notifications yet.</p>
        <?php endif; ?>
        <a class="notif-all" href="<?= e(url(notifications_page_url($__notifUser))) ?>">View all notifications</a>
    </div>
</div>
