<?php
declare(strict_types=1);

require_once __DIR__ . '/../include/functions.php';

/** Signed-in admin plus the counters shown in the sidebar. */
function admin_context(): array
{
    $user = require_role('admin');
    $counts = db_one(
        "SELECT (SELECT COUNT(*) FROM owner_profiles WHERE approval_status = 'pending') AS owners,
                (SELECT COUNT(*) FROM cars WHERE status = 'pending') AS cars,
                (SELECT COUNT(*) FROM bookings WHERE return_issue = 1 AND status IN ('return_requested','completed','active')) AS issues,
                (SELECT COUNT(*) FROM contact_messages WHERE is_read = 0) AS messages"
    ) ?? [];
    return [
        'user' => $user,
        'admin_id' => (int) $user['id'],
        'counts' => array_map('intval', $counts),
    ];
}

/** Hidden inputs for a POST to admin/action.php. */
function admin_action_fields(string $action, int $id, string $back): string
{
    return csrf_field()
        . '<input type="hidden" name="action" value="' . e($action) . '">'
        . '<input type="hidden" name="id" value="' . $id . '">'
        . '<input type="hidden" name="back" value="' . e($back) . '">';
}

/** One-button form for a simple admin action. */
function admin_button(string $action, int $id, string $back, string $label, string $class = 'btn-ghost', string $confirm = ''): string
{
    return '<form method="post" action="' . e(url('admin/action.php')) . '"'
        . ($confirm !== '' ? ' onsubmit="return confirm(\'' . e($confirm) . '\');"' : '') . '>'
        . admin_action_fields($action, $id, $back)
        . '<button class="btn ' . e($class) . ' btn-sm" type="submit">' . e($label) . '</button></form>';
}

/** Current admin URL (relative to the app) to come back to after an action. */
function admin_here(): string
{
    $here = safe_next(ltrim(substr((string) ($_SERVER['REQUEST_URI'] ?? ''), strlen(APP_URL)), '/'));
    return str_starts_with($here, 'admin/') ? $here : 'admin/dashboard.php';
}
