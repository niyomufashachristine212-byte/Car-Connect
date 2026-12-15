<?php
declare(strict_types=1);

require_once __DIR__ . '/_helpers.php';

$admin = require_role('admin');
$adminId = (int) $admin['id'];
$back = safe_next((string) ($_POST['back'] ?? ''));
if (!str_starts_with($back, 'admin/')) {
    $back = 'admin/dashboard.php';
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect($back);
}
if (!csrf_check()) {
    flash_set('error', 'Your session expired. Please try again.');
    redirect($back);
}

$action = (string) ($_POST['action'] ?? '');
$id = (int) ($_POST['id'] ?? 0);
$text = static fn(string $key, int $max = 255): string => mb_substr(trim((string) ($_POST[$key] ?? '')), 0, $max);

mysqli_begin_transaction($conn);
try {
    switch ($action) {
        /* ---------------------------------------------------- owners */
        case 'owner_approve':
        case 'owner_reject':
            $owner = db_one("SELECT u.id, u.full_name FROM users u JOIN owner_profiles p ON p.user_id = u.id WHERE u.id = ? AND u.role = 'owner' FOR UPDATE", 'i', [$id]);
            if ($owner === null) {
                throw new RuntimeException('Owner not found.');
            }
            $approve = $action === 'owner_approve';
            db_exec(
                'UPDATE owner_profiles SET approval_status = ?, reviewed_by = ?, reviewed_at = NOW() WHERE user_id = ?',
                'sii',
                [$approve ? 'approved' : 'rejected', $adminId, $id]
            );
            if ($approve) {
                db_exec("UPDATE users SET status = 'active' WHERE id = ? AND status = 'pending'", 'i', [$id]);
            } else {
                // A rejected owner's listings must not stay bookable.
                db_exec("UPDATE cars SET status = 'hidden' WHERE owner_id = ? AND status IN ('approved','pending')", 'i', [$id]);
            }
            $message = $owner['full_name'] . ($approve ? ' is approved and can now list cars and manage bookings.' : ' was rejected and their listings were hidden.');
            break;

        /* ------------------------------------------------------ cars */
        case 'car_approve':
        case 'car_reject':
        case 'car_hide':
            $car = db_one(
                "SELECT c.id, c.brand, c.model, p.approval_status
                   FROM cars c LEFT JOIN owner_profiles p ON p.user_id = c.owner_id
                  WHERE c.id = ? FOR UPDATE",
                'i',
                [$id]
            );
            if ($car === null) {
                throw new RuntimeException('Vehicle not found.');
            }
            if ($action === 'car_approve' && ($car['approval_status'] ?? '') !== 'approved') {
                throw new RuntimeException('Approve the owner first. Cars from unverified owners cannot be published.');
            }
            if ($action === 'car_approve' && !db_one('SELECT id FROM car_images WHERE car_id = ? LIMIT 1', 'i', [$id])) {
                throw new RuntimeException('This vehicle has no photos. Ask the owner to add at least one before approving.');
            }
            $newStatus = ['car_approve' => 'approved', 'car_reject' => 'rejected', 'car_hide' => 'hidden'][$action];
            db_exec('UPDATE cars SET status = ?, is_featured = IF(? = \'approved\', is_featured, 0) WHERE id = ?', 'ssi', [$newStatus, $newStatus, $id]);
            $message = $car['brand'] . ' ' . $car['model'] . ' is now ' . $newStatus . '.';
            break;

        case 'car_feature':
            $car = db_one('SELECT id, status, is_featured, hero_image FROM cars WHERE id = ? FOR UPDATE', 'i', [$id]);
            if ($car === null) {
                throw new RuntimeException('Vehicle not found.');
            }
            if ((int) $car['is_featured'] === 0 && ($car['status'] !== 'approved' || empty($car['hero_image']))) {
                throw new RuntimeException('Only approved cars with a hero cut-out image can be featured on the home page.');
            }
            db_exec('UPDATE cars SET is_featured = 1 - is_featured WHERE id = ?', 'i', [$id]);
            $message = (int) $car['is_featured'] === 1 ? 'Removed from the home page hero.' : 'Featured on the home page hero.';
            break;

        /* ----------------------------------------------------- users */
        case 'user_suspend':
        case 'user_activate':
            $target = db_one('SELECT id, full_name, role, status FROM users WHERE id = ? FOR UPDATE', 'i', [$id]);
            if ($target === null) {
                throw new RuntimeException('User not found.');
            }
            if ($target['role'] === 'admin' || $id === $adminId) {
                throw new RuntimeException('Administrator accounts cannot be suspended here.');
            }
            if ($action === 'user_suspend') {
                db_exec("UPDATE users SET status = 'suspended' WHERE id = ?", 'i', [$id]);
                db_exec("UPDATE cars SET is_available = 0 WHERE owner_id = ?", 'i', [$id]);
                $message = $target['full_name'] . ' is suspended and can no longer log in. Their cars were set as unavailable.';
            } else {
                $profile = db_one('SELECT approval_status FROM owner_profiles WHERE user_id = ?', 'i', [$id]);
                $status = $target['role'] === 'owner' && ($profile['approval_status'] ?? '') !== 'approved' ? 'pending' : 'active';
                db_exec('UPDATE users SET status = ? WHERE id = ?', 'si', [$status, $id]);
                $message = $target['full_name'] . ' can log in again.';
            }
            break;

        /* -------------------------------------------------- bookings */
        case 'booking_cancel':
            $booking = db_one('SELECT id, start_date, status FROM bookings WHERE id = ? FOR UPDATE', 'i', [$id]);
            if ($booking === null) {
                throw new RuntimeException('Booking not found.');
            }
            if (!in_array($booking['status'], ['pending', 'accepted', 'paid'], true)) {
                throw new RuntimeException('Only bookings that have not started can be cancelled.');
            }
            $paid = booking_paid_amount($id);
            $refund = isset($_POST['refund']) && $_POST['refund'] !== '' ? max(0, (int) $_POST['refund']) : $paid;
            if ($refund > $paid) {
                throw new RuntimeException('The refund cannot be more than the ' . money($paid) . ' paid.');
            }
            $reason = $text('reason');
            if (mb_strlen($reason) < 5) {
                throw new RuntimeException('Enter a reason for the cancellation (at least 5 characters).');
            }
            booking_cancel($booking, 'admin', $reason, $refund);
            $message = 'Booking #' . $id . ' cancelled' . ($refund > 0 ? ' with a ' . money($refund) . ' refund.' : '.');
            break;

        case 'booking_complete':
            $booking = db_one('SELECT id, status FROM bookings WHERE id = ? FOR UPDATE', 'i', [$id]);
            if ($booking === null || !in_array($booking['status'], ['active', 'return_requested'], true)) {
                throw new RuntimeException('Only rentals in progress can be closed.');
            }
            db_exec(
                "UPDATE bookings SET status = 'completed', returned_at = NOW(), return_requested_at = COALESCE(return_requested_at, NOW()),
                        owner_return_note = IF(owner_return_note = '', ?, owner_return_note)
                  WHERE id = ?",
                'si',
                ['Closed by Car Connect support. ' . $text('note', 400), $id]
            );
            $message = 'Booking #' . $id . ' marked as completed.';
            break;

        case 'issue_resolve':
            $updated = db_exec('UPDATE bookings SET return_issue = 0 WHERE id = ? AND return_issue = 1', 'i', [$id]);
            if ($updated !== 1) {
                throw new RuntimeException('This issue has already been resolved.');
            }
            $message = 'Issue on booking #' . $id . ' marked as resolved.';
            break;

        /* -------------------------------------------------- messages */
        case 'message_toggle':
            if (db_exec('UPDATE contact_messages SET is_read = 1 - is_read WHERE id = ?', 'i', [$id]) !== 1) {
                throw new RuntimeException('Message not found.');
            }
            $message = 'Message updated.';
            break;

        /* ------------------------------------------------ categories */
        case 'category_save':
            $name = $text('name', 60);
            $slug = trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower($name)), '-');
            if (mb_strlen($name) < 2 || $slug === '') {
                throw new RuntimeException('Enter a category name of at least 2 characters.');
            }
            if (db_one('SELECT id FROM categories WHERE slug = ? AND id <> ?', 'si', [$slug, $id])) {
                throw new RuntimeException('A category with that name already exists.');
            }
            if ($id > 0) {
                if (db_one('SELECT id FROM categories WHERE id = ?', 'i', [$id]) === null) {
                    throw new RuntimeException('Category not found.');
                }
                db_exec('UPDATE categories SET name = ?, slug = ? WHERE id = ?', 'ssi', [$name, $slug, $id]);
                $message = 'Category renamed.';
            } else {
                db_exec('INSERT INTO categories (name, slug) VALUES (?, ?)', 'ss', [$name, $slug]);
                $message = 'Category added.';
            }
            break;

        case 'category_delete':
            if (db_one('SELECT id FROM cars WHERE category_id = ? LIMIT 1', 'i', [$id])) {
                throw new RuntimeException('This category still has vehicles. Move them to another category first.');
            }
            if (db_exec('DELETE FROM categories WHERE id = ?', 'i', [$id]) !== 1) {
                throw new RuntimeException('Category not found.');
            }
            $message = 'Category deleted.';
            break;

        default:
            throw new RuntimeException('Unknown action.');
    }
    mysqli_commit($conn);
} catch (RuntimeException $ex) {
    mysqli_rollback($conn);
    flash_set('error', $ex->getMessage());
    redirect($back);
} catch (Throwable $ex) {
    mysqli_rollback($conn);
    error_log($ex->getMessage());
    flash_set('error', 'Something went wrong. Please try again.');
    redirect($back);
}

flash_set('success', $message);
redirect($back);
