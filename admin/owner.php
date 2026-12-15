<?php
declare(strict_types=1);

require_once __DIR__ . '/_helpers.php';

$adminContext = admin_context();
$ownerId = (int) ($_GET['id'] ?? 0);
$owner = db_one(
    "SELECT u.id, u.full_name, u.email, u.phone, u.status AS account_status, u.created_at,
            p.id_type, p.national_id, p.license_no, p.id_document, p.id_document_back, p.selfie_document,
            p.date_of_birth, p.district, p.address, p.kyc_submitted_at, p.review_note,
            p.approval_status, p.reviewed_at, r.full_name AS reviewer_name,
            (SELECT COUNT(*) FROM cars c WHERE c.owner_id = u.id) AS car_count
       FROM users u
       JOIN owner_profiles p ON p.user_id = u.id
       LEFT JOIN users r ON r.id = p.reviewed_by
      WHERE u.id = ? AND u.role = 'owner'",
    'i',
    [$ownerId]
);
if ($owner === null) {
    flash_set('error', 'Owner not found.');
    redirect('admin/owners.php');
}

$isPassport = $owner['id_type'] === 'passport';
$documents = [
    'id_front' => [$isPassport ? 'Passport photo page' : 'Front of national ID', $owner['id_document']],
    'id_back' => ['Back of national ID', $owner['id_document_back']],
    'selfie' => ['Selfie holding the ID', $owner['selfie_document']],
];
if ($isPassport) {
    unset($documents['id_back']);
}
$missing = [];
if (empty($owner['id_type']) || $owner['national_id'] === '') {
    $missing[] = 'ID number';
}
if (empty($owner['date_of_birth'])) {
    $missing[] = 'date of birth';
}
foreach ($documents as [$label, $file]) {
    if (empty($file)) {
        $missing[] = mb_strtolower($label);
    }
}
$age = null;
if (!empty($owner['date_of_birth'])) {
    $age = (new DateTimeImmutable((string) $owner['date_of_birth']))->diff(new DateTimeImmutable('today'))->y;
}

$adminTitle = 'KYC · ' . $owner['full_name'];
$adminActivePage = 'owners';
$here = 'admin/owner.php?id=' . $ownerId;
require __DIR__ . '/_layout_top.php';
?>
<div class="owner-detail-actions">
    <a class="owner-view-link" href="<?= e(url('admin/owners.php')) ?>">&larr; All owners</a>
    <div class="owner-request-actions">
        <span class="owner-listing-status owner-listing-<?= e($owner['approval_status']) ?>"><?= e($owner['approval_status']) ?></span>
        <?php if ($owner['approval_status'] !== 'approved' && !$missing): ?>
            <?= admin_button('owner_approve', $ownerId, $here, 'Approve owner', 'btn-accent') ?>
        <?php endif; ?>
        <a class="owner-view-link" href="<?= e(url('admin/cars.php?owner=' . $ownerId)) ?>"><?= (int) $owner['car_count'] ?> car(s)</a>
    </div>
</div>

<?php if ($missing): ?>
    <div class="owner-verification"><?= icon('flag') ?><div><b>KYC is incomplete</b><p>Missing: <?= e(implode(', ', $missing)) ?>. The owner must complete it from their profile before you can approve.</p></div></div>
<?php endif; ?>
<?php if ($owner['approval_status'] === 'rejected' && $owner['review_note'] !== ''): ?>
    <div class="kyc-status kyc-status-rejected"><?= icon('x-mark') ?><div><b>Rejected</b><p><?= e($owner['review_note']) ?></p></div></div>
<?php endif; ?>

<section class="owner-panel owner-vehicle-detail">
    <div class="owner-detail-heading">
        <div>
            <p class="owner-eyebrow">IDENTITY VERIFICATION</p>
            <h2><?= e($owner['full_name']) ?></h2>
            <p><?= e($owner['email']) ?> · <?= e($owner['phone']) ?></p>
        </div>
    </div>
    <div class="owner-detail-grid">
        <div><small>ID type</small><b><?= $owner['id_type'] ? ($isPassport ? 'Passport' : 'National ID') : 'Not provided' ?></b></div>
        <div><small>ID / passport number</small><b><?= e($owner['national_id'] ?: '—') ?></b></div>
        <div><small>Date of birth</small><b><?= $owner['date_of_birth'] ? e(date('j M Y', strtotime((string) $owner['date_of_birth']))) . ' (' . $age . ' yrs)' : '—' ?></b></div>
        <div><small>District</small><b><?= e($owner['district'] ?: '—') ?></b></div>
        <div><small>Address</small><b><?= e($owner['address'] ?: '—') ?></b></div>
        <div><small>Driving licence</small><b><?= e($owner['license_no'] ?: '—') ?></b></div>
        <div><small>Submitted</small><b><?= $owner['kyc_submitted_at'] ? e(date('j M Y, H:i', strtotime((string) $owner['kyc_submitted_at']))) : '—' ?></b></div>
        <div><small>Joined</small><b><?= e(date('j M Y', strtotime((string) $owner['created_at']))) ?></b></div>
        <div><small>Last review</small><b><?= $owner['reviewed_at'] ? e(date('j M Y', strtotime((string) $owner['reviewed_at'])) . ' by ' . ($owner['reviewer_name'] ?? 'admin')) : 'Not reviewed yet' ?></b></div>
    </div>
    <div class="owner-detail-description">
        <h3>Documents</h3>
        <p>Check that the name and number match, the photos are sharp, and the selfie shows the same person holding the same ID.</p>
        <div class="kyc-doc-grid">
            <?php foreach ($documents as $doc => [$label, $file]): ?>
                <figure class="kyc-doc">
                    <?php if (!empty($file)): ?>
                        <a href="<?= e(url('admin/owner_document.php?id=' . $ownerId . '&doc=' . $doc)) ?>" target="_blank" rel="noopener">
                            <img src="<?= e(url('admin/owner_document.php?id=' . $ownerId . '&doc=' . $doc)) ?>" alt="<?= e($label) ?>">
                        </a>
                    <?php else: ?>
                        <div class="kyc-doc-missing"><?= icon('photo') ?><span>Not uploaded</span></div>
                    <?php endif; ?>
                    <figcaption><?= e($label) ?></figcaption>
                </figure>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php if ($owner['approval_status'] !== 'rejected'): ?>
    <form class="owner-panel admin-inline-form admin-reason-form" method="post" action="<?= e(url('admin/action.php')) ?>">
        <?= admin_action_fields('owner_reject', $ownerId, $here) ?>
        <label>Reject with reason
            <input type="text" name="note" minlength="5" maxlength="200" placeholder="Shown to the owner, e.g. the ID photo is blurry" required>
        </label>
        <button class="btn btn-ghost btn-sm" type="submit">Reject owner</button>
    </form>
<?php endif; ?>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
