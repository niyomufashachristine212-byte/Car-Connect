<?php
declare(strict_types=1);

require_once __DIR__ . '/_helpers.php';

$adminContext = admin_context();
$roles = ['renter', 'owner', 'admin'];
$statuses = ['active', 'pending', 'suspended'];
$role = in_array($_GET['role'] ?? '', $roles, true) ? (string) $_GET['role'] : '';
$status = in_array($_GET['status'] ?? '', $statuses, true) ? (string) $_GET['status'] : '';
$q = is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']), 0, 100) : '';
$like = '%' . $q . '%';
$users = db_all(
    "SELECT u.id, u.full_name, u.email, u.phone, u.role, u.status, u.created_at,
            (SELECT COUNT(*) FROM bookings b WHERE b.renter_id = u.id) AS trips,
            (SELECT COUNT(*) FROM cars c WHERE c.owner_id = u.id) AS cars
       FROM users u
      WHERE (? = '' OR u.role = ?) AND (? = '' OR u.status = ?)
        AND (? = '' OR u.full_name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)
      ORDER BY u.created_at DESC LIMIT 500",
    'ssssssss',
    [$role, $role, $status, $status, $q, $like, $like, $like]
);

$adminTitle = 'Users';
$adminActivePage = 'users';
$here = admin_here();
require __DIR__ . '/_layout_top.php';
?>
<section class="owner-welcome">
    <div>
        <p class="owner-eyebrow">ACCOUNTS</p>
        <h2>Users</h2>
        <p>Suspend accounts that break the rules and restore them when resolved. Suspended users cannot log in.</p>
    </div>
</section>

<section class="owner-panel owner-table-panel">
    <div class="owner-panel-heading owner-booking-heading">
        <div><h2><?= $q !== '' ? 'Results for “' . e($q) . '”' : 'All users' ?></h2><p><?= count($users) ?> result<?= count($users) === 1 ? '' : 's' ?></p></div>
        <form class="owner-filter-form admin-filters" method="get">
            <?php if ($q !== ''): ?><input type="hidden" name="q" value="<?= e($q) ?>"><?php endif; ?>
            <select name="role" aria-label="Role" onchange="this.form.submit()">
                <option value="">All roles</option>
                <?php foreach ($roles as $r): ?><option value="<?= $r ?>" <?= $role === $r ? 'selected' : '' ?>><?= ucfirst($r) ?>s</option><?php endforeach; ?>
            </select>
            <select name="status" aria-label="Status" onchange="this.form.submit()">
                <option value="">All statuses</option>
                <?php foreach ($statuses as $s): ?><option value="<?= $s ?>" <?= $status === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach; ?>
            </select>
        </form>
    </div>
    <?php if ($users): ?>
        <div class="owner-table-scroll">
            <table class="owner-table">
                <thead><tr><th>Name</th><th>Phone</th><th>Role</th><th>Activity</th><th>Joined</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                <?php foreach ($users as $u): ?>
                    <tr>
                        <td><b><?= e($u['full_name']) ?></b><small><?= e($u['email']) ?></small></td>
                        <td><?= e($u['phone']) ?></td>
                        <td><?= e(ucfirst($u['role'])) ?></td>
                        <td><?= (int) $u['trips'] ?> booking<?= (int) $u['trips'] === 1 ? '' : 's' ?><?php if ($u['role'] === 'owner'): ?><small><a href="<?= e(url('admin/cars.php?owner=' . (int) $u['id'])) ?>"><?= (int) $u['cars'] ?> car<?= (int) $u['cars'] === 1 ? '' : 's' ?></a></small><?php endif; ?></td>
                        <td><?= e(date('j M Y', strtotime($u['created_at']))) ?></td>
                        <td><span class="owner-listing-status owner-account-<?= e($u['status']) ?>"><?= e($u['status']) ?></span></td>
                        <td>
                            <?php if ($u['role'] === 'admin'): ?>
                                <span class="owner-table-note">—</span>
                            <?php elseif ($u['status'] === 'suspended'): ?>
                                <?= admin_button('user_activate', (int) $u['id'], $here, 'Reactivate', 'btn-accent') ?>
                            <?php else: ?>
                                <?= admin_button('user_suspend', (int) $u['id'], $here, 'Suspend', 'btn-ghost', 'Suspend this account? The user will be logged out.') ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="owner-empty-table"><span><?= icon('users') ?></span><b>No users found</b></div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
