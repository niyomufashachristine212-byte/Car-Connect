<?php
declare(strict_types=1);

require_once __DIR__ . '/_helpers.php';

$ownerContext = owner_context();
$ownerId = $ownerContext['owner_id'];
$user = $ownerContext['user'];
$profile = db_one(
    'SELECT id_type, national_id, date_of_birth, district, address, id_document, id_document_back, selfie_document,
            approval_status, review_note, kyc_submitted_at
       FROM owner_profiles WHERE user_id = ?',
    'i',
    [$ownerId]
) ?? ['id_type' => '', 'national_id' => '', 'date_of_birth' => '', 'district' => '', 'address' => '', 'id_document' => null,
      'id_document_back' => null, 'selfie_document' => null, 'approval_status' => 'pending', 'review_note' => '', 'kyc_submitted_at' => null];
$errors = [];
$old = [
    'full_name' => (string) $user['full_name'],
    'email' => (string) $user['email'],
    'phone' => (string) $user['phone'],
];
$kyc = owner_kyc_defaults();
foreach ($kyc as $key => $_value) {
    $kyc[$key] = (string) ($profile[$key] ?? '');
}
$savedKyc = $kyc;
$publicPhotoDirectory = __DIR__ . '/../uploads/profiles';
$privateDocumentDirectory = owner_private_document_directory();
$newPhoto = null;
$kycUploads = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($old as $key => $_value) {
        if (isset($_POST[$key]) && is_scalar($_POST[$key])) {
            $old[$key] = trim((string) $_POST[$key]);
        }
    }
    $kyc = owner_kyc_from_post($kyc);

    if (!csrf_check()) {
        $errors[] = 'Your session expired. Please try again.';
    }
    if (mb_strlen($old['full_name']) < 3 || mb_strlen($old['full_name']) > 120) {
        $errors[] = 'Enter your full name.';
    }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($old['email']) > 190) {
        $errors[] = 'Enter a valid e-mail address.';
    }
    if (!preg_match('/^\+?[0-9 ]{9,15}$/', $old['phone'])) {
        $errors[] = 'Enter a valid phone number, e.g. +250 788 123 456.';
    }
    $errors = array_merge($errors, owner_validate_kyc($kyc));
    $imageFields = owner_kyc_image_fields($kyc['id_type']);
    foreach ($imageFields as $field => $label) {
        $hasNew = (int) ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
        if (!$hasNew && empty($profile[owner_kyc_column($field)])) {
            $errors[] = 'Upload a photo of the ' . $label . '.';
        }
    }
    if (!$errors && db_one('SELECT id FROM users WHERE email = ? AND id <> ?', 'si', [$old['email'], $ownerId])) {
        $errors[] = 'That e-mail address is already in use.';
    }
    if (!$errors && db_one('SELECT user_id FROM owner_profiles WHERE id_type = ? AND national_id = ? AND user_id <> ?', 'ssi', [$kyc['id_type'], $kyc['national_id'], $ownerId])) {
        $errors[] = 'Another owner account uses this ID number. Please contact support.';
    }

    if (!$errors) {
        try {
            $newPhoto = owner_profile_store_image($_FILES['profile_photo'] ?? [], $publicPhotoDirectory, false);
            foreach ($imageFields as $field => $_label) {
                $kycUploads[$field] = owner_profile_store_image($_FILES[$field] ?? [], $privateDocumentDirectory, true);
            }
        } catch (RuntimeException $ex) {
            $errors[] = $ex->getMessage();
        } catch (Throwable $ex) {
            error_log($ex->getMessage());
            $errors[] = 'An image could not be processed. Please try again.';
        }
    }

    if (!$errors) {
        $kycChanged = $kyc !== $savedKyc || array_filter($kycUploads) !== [];
        $resubmit = $kycChanged && $profile['approval_status'] !== 'pending';
        $documents = [];
        foreach (['id_front', 'id_back', 'selfie'] as $field) {
            $column = owner_kyc_column($field);
            $documents[$column] = $kycUploads[$field]['stored'] ?? ($profile[$column] ?? null);
        }
        if ($kyc['id_type'] === 'passport') {
            $documents['id_document_back'] = null; // passports have no back side
        }
        $photoPath = $newPhoto['stored'] ?? ($user['profile_photo'] ?? null);
        mysqli_begin_transaction($conn);
        try {
            db_exec(
                'UPDATE users SET full_name = ?, email = ?, phone = ?, profile_photo = ? WHERE id = ?',
                'ssssi',
                [$old['full_name'], $old['email'], $old['phone'], $photoPath, $ownerId]
            );
            db_exec(
                'UPDATE owner_profiles
                    SET id_type = ?, national_id = ?, date_of_birth = ?, district = ?, address = ?,
                        id_document = ?, id_document_back = ?, selfie_document = ?,
                        approval_status = IF(?, \'pending\', approval_status),
                        review_note = IF(?, \'\', review_note),
                        kyc_submitted_at = IF(?, NOW(), kyc_submitted_at)
                  WHERE user_id = ?',
                'ssssssssiiii',
                [$kyc['id_type'], $kyc['national_id'], $kyc['date_of_birth'], $kyc['district'], $kyc['address'],
                 $documents['id_document'], $documents['id_document_back'], $documents['selfie_document'],
                 $resubmit ? 1 : 0, $resubmit ? 1 : 0, $kycChanged ? 1 : 0, $ownerId]
            );
            if ($resubmit) {
                notify_admins('account', 'Owner resubmitted KYC', $old['full_name'] . ' updated their identity details.', 'admin/owner.php?id=' . $ownerId);
                notify($ownerId, 'account', 'Identity check submitted', 'Your updated details are being reviewed. Booking actions are paused until you are verified again.', 'owner/profile.php');
            }
            mysqli_commit($conn);
        } catch (Throwable $ex) {
            mysqli_rollback($conn);
            owner_kyc_discard(array_merge([$newPhoto], array_values($kycUploads)));
            if ($ex instanceof mysqli_sql_exception && $ex->getCode() === 1062) {
                $errors[] = 'That e-mail address is already in use.';
            } else {
                error_log($ex->getMessage());
                $errors[] = 'Your profile could not be saved. Please try again.';
            }
        }

        if (!$errors) {
            if ($newPhoto !== null) {
                owner_profile_remove_file((string) ($user['profile_photo'] ?? ''), $publicPhotoDirectory, false);
            }
            foreach (['id_document', 'id_document_back', 'selfie_document'] as $column) {
                if (!empty($profile[$column]) && $profile[$column] !== $documents[$column]) {
                    owner_profile_remove_file((string) $profile[$column], $privateDocumentDirectory, true);
                }
            }
            flash_set('success', $resubmit
                ? 'Profile saved. Your identity details were sent for verification.'
                : 'Your profile has been updated.');
            redirect('owner/profile.php');
        }
    } else {
        owner_kyc_discard(array_merge([$newPhoto], array_values($kycUploads)));
    }
}

$ownerTitle = 'My profile';
$ownerActivePage = 'profile';
require __DIR__ . '/_layout_top.php';
?>
<section class="owner-welcome">
    <div>
        <p class="owner-eyebrow">ACCOUNT DETAILS</p>
        <h2>My profile</h2>
        <p>Keep your contact and owner identification details up to date.</p>
    </div>
</section>

<?php $kycStatus = $profile['approval_status']; ?>
<div class="kyc-status kyc-status-<?= e($kycStatus) ?>">
    <?= icon($kycStatus === 'approved' ? 'check-badge' : 'shield-check') ?>
    <div>
        <?php if ($kycStatus === 'approved'): ?>
            <b>Verified owner</b><p>Your identity has been verified. Your approved cars are visible to renters.</p>
        <?php elseif ($kycStatus === 'rejected'): ?>
            <b>Verification not approved</b>
            <p><?= $profile['review_note'] !== '' ? 'Reason: ' . e($profile['review_note']) . ' ' : '' ?>Correct your details or upload clearer photos below and save to submit again.</p>
        <?php else: ?>
            <b>Verification in progress</b>
            <p><?= $profile['kyc_submitted_at'] ? 'Submitted ' . e(date('j M Y', strtotime((string) $profile['kyc_submitted_at']))) . '. ' : 'Complete the identity section below. ' ?>We usually review within one business day and will notify you.</p>
        <?php endif; ?>
    </div>
</div>

<?php if ($errors): ?>
    <div class="owner-form-errors" role="alert">
        <b>Please check the following:</b>
        <ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<form class="owner-panel owner-upload-form owner-profile-form" method="post" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <div class="owner-profile-photo">
        <?php if (!empty($user['profile_photo'])): ?>
            <img src="<?= e(url($user['profile_photo'])) ?>" alt="Current profile photo">
        <?php else: ?>
            <span class="owner-avatar"><?= e(mb_strtoupper(mb_substr($user['full_name'], 0, 1))) ?></span>
        <?php endif; ?>
        <div>
            <b>Profile photo</b>
            <p>JPG, PNG, or WebP, up to 5 MB.</p>
            <input type="file" name="profile_photo" accept="image/jpeg,image/png,image/webp">
        </div>
    </div>

    <div class="owner-form-grid">
        <label>Full name
            <input type="text" name="full_name" maxlength="120" value="<?= e($old['full_name']) ?>" autocomplete="name" required>
        </label>
        <label>E-mail address
            <input type="email" name="email" maxlength="190" value="<?= e($old['email']) ?>" autocomplete="email" required>
        </label>
        <label>Contact number
            <input type="tel" name="phone" maxlength="30" value="<?= e($old['phone']) ?>" placeholder="+250 788 123 456" autocomplete="tel" required>
        </label>
    </div>

    <h3 class="owner-form-section">Identity verification (KYC)</h3>
    <p class="owner-table-note" style="margin-bottom:12px">Changing these details or photos sends your account for verification again. Documents are private: only you and our verification team can see them.</p>
    <div class="owner-form-grid">
        <label>ID type
            <select name="id_type" required>
                <option value="">Choose</option>
                <option value="national_id" <?= $kyc['id_type'] === 'national_id' ? 'selected' : '' ?>>Rwandan national ID</option>
                <option value="passport" <?= $kyc['id_type'] === 'passport' ? 'selected' : '' ?>>Passport</option>
            </select>
        </label>
        <label>ID / passport number
            <input type="text" name="national_id" maxlength="40" value="<?= e($kyc['national_id']) ?>" autocomplete="off" required>
        </label>
        <label>Date of birth
            <input type="date" name="date_of_birth" value="<?= e($kyc['date_of_birth']) ?>" max="<?= e(date('Y-m-d', strtotime('-18 years'))) ?>" required>
        </label>
        <label>District
            <select name="district" required>
                <option value="">Choose district</option>
                <?php foreach (rwanda_districts() as $district): ?><option <?= $kyc['district'] === $district ? 'selected' : '' ?>><?= e($district) ?></option><?php endforeach; ?>
            </select>
        </label>
        <label class="owner-upload-full">Home address (sector, cell, street)
            <input type="text" name="address" maxlength="190" value="<?= e($kyc['address']) ?>" required>
        </label>
    </div>
    <div class="kyc-doc-grid">
        <?php foreach (['id_front' => ['id_document', 'Front of ID / passport page'], 'id_back' => ['id_document_back', 'Back of national ID'], 'selfie' => ['selfie_document', 'Selfie holding your ID']] as $field => [$column, $label]): ?>
            <div class="kyc-doc">
                <b><?= e($label) ?></b>
                <?php if (!empty($profile[$column])): ?>
                    <img src="<?= e(url('owner/profile_document.php?doc=' . $field)) ?>" alt="<?= e($label) ?>">
                <?php else: ?>
                    <div class="kyc-doc-missing"><?= icon('photo') ?><span>Not uploaded</span></div>
                <?php endif; ?>
                <input type="file" name="<?= e($field) ?>" accept="image/jpeg,image/png,image/webp" aria-label="Upload <?= e(strtolower($label)) ?>">
            </div>
        <?php endforeach; ?>
    </div>

    <div class="owner-form-footer">
        <p>Contact details update straight away. Identity changes are checked by our team.</p>
        <button class="btn btn-dark" type="submit">Save profile</button>
    </div>
</form>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
