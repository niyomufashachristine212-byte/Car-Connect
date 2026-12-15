<?php
declare(strict_types=1);

require_once __DIR__ . '/_helpers.php';

$adminContext = admin_context();
$statuses = ['pending', 'approved', 'rejected'];
$status = in_array($_GET['status'] ?? '', $statuses, true) ? (string) $_GET['status'] : '';
$owners = db_all(
    "SELECT u.id, u.full_name, u.email, u.phone, u.status AS account_status, u.created_at,
            p.approval_status, p.id_type, p.national_id, p.id_document, p.reviewed_at,
            (SELECT COUNT(*) FROM cars c WHERE c.owner_id = u.id) AS car_count
       FROM users u JOIN owner_profiles p ON p.user_id = u.id
      WHERE u.role = 'owner' AND (? = '' OR p.approval_status = ?)
      ORDER BY FIELD(p.approval_status, 'pending', 'approved', 'rejected'), u.created_at DESC",
    'ss',
    [$status, $status]
);

$adminTitle = 'Owner approvals';
$adminActivePage = 'owners';
$here = admin_here();
require __DIR__ . '/_layout_top.php';
?>
<section class="owner-welcome">
    <div>
        <p class="owner-eyebrow">VERIFICATION</p>
        <h2>Car owners</h2>
        <p>Check each owner's identity before they can publish cars and accept bookings.</p>
    </div>
</section>

<section class="owner-panel owner-table-panel">
    <div class="owner-panel-heading owner-booking-heading">
        <div><h2><?= $status === '' ? 'All owners' : e(ucfirst($status) . ' owners') ?></h2><p><?= count($owners) ?> result<?= count($owners) === 1 ? '' : 's' ?></p></div>
        <form class="owner-filter-form" method="get">
            <label class="sr-only" for="ownerStatus">Filter</label>
            <select id="ownerStatus" name="status" onchange="this.form.submit()">
                <option value="">All</option>
                <?php foreach ($statuses as $s): ?><option value="<?= $s ?>" <?= $status === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach; ?>
            </select>
            <noscript><button class="btn btn-ghost btn-sm" type="submit">Filter</button></noscript>
        </form>
    </div>
    <?php if ($owners): ?>
        <div class="owner-table-scroll">
            <table class="owner-table">
                <thead><tr><th>Owner</th><th>Phone</th><th>Identification</th><th>Cars</th><th>Profile</th><th>Account</th><th>Actions</th></tr></thead>
                <tbody>
                <?php foreach ($owners as $o): ?>
                    <tr>
                        <td><b><?= e($o['full_name']) ?></b><small><?= e($o['email']) ?></small></td>
                        <td><?= e($o['phone']) ?></td>
                        <td>
                            <?php if ($o['id_type']): ?>
                                <b><?= $o['id_type'] === 'passport' ? 'Passport' : 'National ID' ?></b><small><?= e($o['national_id']) ?></small>
                            <?php else: ?>
                                <span class="owner-table-note">Not provided</span>
                            <?php endif; ?>
                            <?php if ($o['id_document']): ?>
                                <a class="owner-table-link" href="<?= e(url('admin/owner_document.php?id=' . (int) $o['id'])) ?>" target="_blank" rel="noopener">View ID image</a>
                            <?php endif; ?>
                        </td>
                        <td><a class="owner-table-link" href="<?= e(url('admin/cars.php?owner=' . (int) $o['id'])) ?>"><?= (int) $o['car_count'] ?></a></td>
                        <td><span class="owner-listing-status owner-listing-<?= e($o['approval_status']) ?>"><?= e($o['approval_status']) ?></span></td>
                        <td><span class="owner-listing-status owner-account-<?= e($o['account_status']) ?>"><?= e($o['account_status']) ?></span></td>
                        <td><div class="owner-request-actions">
                            <?php if ($o['approval_status'] !== 'approved'): ?>
                                <?= admin_button('owner_approve', (int) $o['id'], $here, 'Approve', 'btn-accent') ?>
                            <?php endif; ?>
                            <?php if ($o['approval_status'] !== 'rejected'): ?>
                                <?= admin_button('owner_reject', (int) $o['id'], $here, 'Reject', 'btn-ghost', 'Reject this owner? Their listings will be hidden.') ?>
                            <?php endif; ?>
                        </div></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="owner-empty-table"><span><?= icon('users') ?></span><b>No owners found</b></div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
