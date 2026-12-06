<?php
declare(strict_types=1);

require_once __DIR__ . '/_helpers.php';

function owner_profile_store_image(array $file, string $directory, bool $private): ?array
{
    $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($error === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($error !== UPLOAD_ERR_OK) {
        throw new RuntimeException('An image could not be uploaded. Please choose it again.');
    }

    $temporaryPath = (string) ($file['tmp_name'] ?? '');
    $fileSize = (int) ($file['size'] ?? 0);
    if ($temporaryPath === '' || !is_uploaded_file($temporaryPath) || $fileSize < 1 || $fileSize > 5 * 1024 * 1024) {
        throw new RuntimeException('Images must be smaller than 5 MB.');
    }

    $imageInfo = getimagesize($temporaryPath);
    if ($imageInfo === false || $imageInfo[0] > 10000 || $imageInfo[1] > 10000) {
        throw new RuntimeException('Upload a valid image file.');
    }

    $fileInfo = finfo_open(FILEINFO_MIME_TYPE);
    if ($fileInfo === false) {
        throw new RuntimeException('Image validation is unavailable. Please contact support.');
    }
    $mimeType = finfo_file($fileInfo, $temporaryPath);
    finfo_close($fileInfo);

    $mimeExtensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!is_string($mimeType) || !isset($mimeExtensions[$mimeType])) {
        throw new RuntimeException('Images must be JPG, PNG, or WebP files.');
    }

    if (!is_dir($directory) && !mkdir($directory, $private ? 0700 : 0755, true) && !is_dir($directory)) {
        throw new RuntimeException('The image upload directory is unavailable. Please contact support.');
    }

    $fileName = bin2hex(random_bytes(16)) . '.' . $mimeExtensions[$mimeType];
    $destination = $directory . DIRECTORY_SEPARATOR . $fileName;
    if (!move_uploaded_file($temporaryPath, $destination)) {
        throw new RuntimeException('An image could not be saved. Please try again.');
    }

    return [
        'stored' => $private ? $fileName : 'uploads/profiles/' . $fileName,
        'absolute' => $destination,
    ];
}

function owner_profile_remove_file(?string $path, string $directory, bool $private): void
{
    if ($path === null || $path === '') {
        return;
    }
    $fileName = $private ? $path : basename($path);
    if (!preg_match('/\A[a-f0-9]{32}\.(jpg|png|webp)\z/', $fileName)) {
        return;
    }
    if (!$private && $path !== 'uploads/profiles/' . $fileName) {
        return;
    }
    $absolute = $directory . DIRECTORY_SEPARATOR . $fileName;
    if (is_file($absolute) && !unlink($absolute)) {
        error_log('Unable to remove a replaced owner profile image.');
    }
}

$ownerContext = owner_context();
$ownerId = $ownerContext['owner_id'];
$user = $ownerContext['user'];
$profile = db_one(
    'SELECT id_type, national_id, id_document FROM owner_profiles WHERE user_id = ?',
    'i',
    [$ownerId]
) ?? ['id_type' => '', 'national_id' => '', 'id_document' => null];
$errors = [];
$old = [
    'full_name' => (string) $user['full_name'],
    'email' => (string) $user['email'],
    'phone' => (string) $user['phone'],
    'id_type' => (string) ($profile['id_type'] ?? ''),
    'national_id' => (string) ($profile['national_id'] ?? ''),
];
$publicPhotoDirectory = __DIR__ . '/../uploads/profiles';
$privateDocumentDirectory = owner_private_document_directory();
$newPhoto = null;
$newDocument = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($old as $key => $_value) {
        if (isset($_POST[$key]) && is_scalar($_POST[$key])) {
            $old[$key] = trim((string) $_POST[$key]);
        }
    }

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
    if (!in_array($old['id_type'], ['', 'national_id', 'passport'], true)) {
        $errors[] = 'Choose a valid identification type.';
    }
    if (mb_strlen($old['national_id']) > 40 || ($old['national_id'] !== '' && !preg_match('/^[A-Za-z0-9 -]{4,40}$/', $old['national_id']))) {
        $errors[] = 'Enter a valid ID number (4-40 letters or numbers).';
    }
    if (($old['id_type'] === '') !== ($old['national_id'] === '')) {
        $errors[] = 'Choose an ID type and enter its number together.';
    }
    if (($old['id_type'] === '' || $old['national_id'] === '') && (int) ($_FILES['id_document']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $errors[] = 'Choose an ID type and enter its number before uploading an ID image.';
    }
    if (!$errors && db_one('SELECT id FROM users WHERE email = ? AND id <> ?', 'si', [$old['email'], $ownerId])) {
        $errors[] = 'That e-mail address is already in use.';
    }

    if (!$errors) {
        try {
            $newPhoto = owner_profile_store_image($_FILES['profile_photo'] ?? [], $publicPhotoDirectory, false);
            $newDocument = owner_profile_store_image($_FILES['id_document'] ?? [], $privateDocumentDirectory, true);
        } catch (RuntimeException $ex) {
            $errors[] = $ex->getMessage();
        } catch (Throwable $ex) {
            error_log($ex->getMessage());
            $errors[] = 'An image could not be processed. Please try again.';
        }
    }

    if (!$errors) {
        $photoPath = $newPhoto['stored'] ?? ($user['profile_photo'] ?? null);
        $documentPath = $newDocument['stored'] ?? ($profile['id_document'] ?? null);
        mysqli_begin_transaction($conn);
        try {
            db_exec(
                'UPDATE users SET full_name = ?, email = ?, phone = ?, profile_photo = ? WHERE id = ?',
                'ssssi',
                [$old['full_name'], $old['email'], $old['phone'], $photoPath, $ownerId]
            );
            db_exec(
                'INSERT INTO owner_profiles (user_id, id_type, national_id, id_document) VALUES (?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE id_type = VALUES(id_type), national_id = VALUES(national_id), id_document = VALUES(id_document)',
                'isss',
                [$ownerId, $old['id_type'] !== '' ? $old['id_type'] : null, $old['national_id'], $documentPath]
            );
            mysqli_commit($conn);

            if ($newPhoto !== null) {
                owner_profile_remove_file((string) ($user['profile_photo'] ?? ''), $publicPhotoDirectory, false);
            }
            if ($newDocument !== null) {
                owner_profile_remove_file((string) ($profile['id_document'] ?? ''), $privateDocumentDirectory, true);
            }
            flash_set('success', 'Your profile has been updated.');
            redirect('owner/profile.php');
        } catch (mysqli_sql_exception $ex) {
            mysqli_rollback($conn);
            foreach ([$newPhoto, $newDocument] as $upload) {
                if ($upload !== null && is_file($upload['absolute'])) {
                    unlink($upload['absolute']);
                }
            }
            if ($ex->getCode() === 1062) {
                $errors[] = 'That e-mail address is already in use.';
            } else {
                error_log($ex->getMessage());
                $errors[] = 'Your profile could not be saved. Please try again.';
            }
        } catch (Throwable $ex) {
            mysqli_rollback($conn);
            foreach ([$newPhoto, $newDocument] as $upload) {
                if ($upload !== null && is_file($upload['absolute'])) {
                    unlink($upload['absolute']);
                }
            }
            error_log($ex->getMessage());
            $errors[] = 'Your profile could not be saved. Please try again.';
        }
    } elseif ($newPhoto !== null || $newDocument !== null) {
        foreach ([$newPhoto, $newDocument] as $upload) {
            if ($upload !== null && is_file($upload['absolute'])) {
                unlink($upload['absolute']);
            }
        }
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
        <label>Identification type
            <select name="id_type">
                <option value="">Not provided</option>
                <option value="national_id" <?= $old['id_type'] === 'national_id' ? 'selected' : '' ?>>National ID</option>
                <option value="passport" <?= $old['id_type'] === 'passport' ? 'selected' : '' ?>>Passport</option>
            </select>
        </label>
        <label>ID number
            <input type="text" name="national_id" maxlength="40" value="<?= e($old['national_id']) ?>" autocomplete="off">
        </label>
        <label class="owner-upload-full">Identification image (optional, JPG/PNG/WebP, max 5 MB)
            <input type="file" name="id_document" accept="image/jpeg,image/png,image/webp">
        </label>
    </div>

    <?php if (!empty($profile['id_document'])): ?>
        <div class="owner-id-document">
            <b>Current identification image</b>
            <img src="<?= e(url('owner/profile_document.php')) ?>" alt="Your private identification image">
            <p>Only you can view this uploaded image from your owner account.</p>
        </div>
    <?php endif; ?>

    <div class="owner-form-footer">
        <p>Updating your details does not change your owner verification status.</p>
        <button class="btn btn-dark" type="submit">Save profile</button>
    </div>
</form>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
