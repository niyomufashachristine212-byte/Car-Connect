<?php
declare(strict_types=1);

require_once __DIR__ . '/../include/functions.php';

$user = require_login();
$userId = (int) $user['id'];
$action = (string) ($_REQUEST['action'] ?? '');
$back = safe_next((string) ($_REQUEST['back'] ?? ''));
if ($back === '') {
    $back = notifications_page_url($user);
}

// Opening a notification marks it read and follows its link.
if ($action === 'open') {
    $n = db_one('SELECT id, link FROM notifications WHERE id = ? AND user_id = ?', 'ii', [(int) ($_GET['id'] ?? 0), $userId]);
    if ($n === null) {
        flash_set('error', 'Notification not found.');
        redirect(notifications_page_url($user));
    }
    db_exec('UPDATE notifications SET is_read = 1 WHERE id = ?', 'i', [(int) $n['id']]);
    $link = safe_next((string) $n['link']);
    redirect($link !== '' ? $link : notifications_page_url($user));
}

$token = (string) ($_REQUEST['csrf'] ?? '');
if (!isset($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $token)) {
    flash_set('error', 'Your session expired. Please try again.');
    redirect($back);
}

$id = (int) ($_REQUEST['id'] ?? 0);
switch ($action) {
    case 'read_all':
        db_exec('UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0', 'i', [$userId]);
        flash_set('success', 'All notifications marked as read.');
        break;
    case 'read':
    case 'unread':
        db_exec('UPDATE notifications SET is_read = ? WHERE id = ? AND user_id = ?', 'iii', [$action === 'read' ? 1 : 0, $id, $userId]);
        break;
    case 'delete':
        db_exec('DELETE FROM notifications WHERE id = ? AND user_id = ?', 'ii', [$id, $userId]);
        flash_set('success', 'Notification deleted.');
        break;
    case 'clear_read':
        db_exec('DELETE FROM notifications WHERE user_id = ? AND is_read = 1', 'i', [$userId]);
        flash_set('success', 'Read notifications cleared.');
        break;
    default:
        flash_set('error', 'Unknown notification action.');
}
redirect($back);
