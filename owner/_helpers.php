<?php
declare(strict_types=1);

require_once __DIR__ . '/../include/functions.php';

function owner_context(): array
{
    $user = require_role('owner');
    $ownerId = (int) $user['id'];
    $profile = db_one('SELECT approval_status FROM owner_profiles WHERE user_id = ?', 'i', [$ownerId]);
    $profileStatus = $profile['approval_status'] ?? 'pending';
    $pendingCount = db_one(
        "SELECT COUNT(*) AS total
           FROM bookings b JOIN cars c ON c.id = b.car_id
          WHERE c.owner_id = ? AND b.status = 'pending'",
        'i',
        [$ownerId]
    );
    $notifications = db_all(
        "SELECT b.id, b.start_date, c.brand, c.model, u.full_name AS renter_name
           FROM bookings b
           JOIN cars c ON c.id = b.car_id
           JOIN users u ON u.id = b.renter_id
          WHERE c.owner_id = ? AND b.status = 'pending'
          ORDER BY b.created_at DESC LIMIT 5",
        'i',
        [$ownerId]
    );

    return [
        'user' => $user,
        'owner_id' => $ownerId,
        'profile_status' => $profileStatus,
        'can_manage_bookings' => $user['status'] === 'active' && $profileStatus === 'approved',
        'pending_count' => (int) ($pendingCount['total'] ?? 0),
        'notifications' => $notifications,
    ];
}

function owner_private_document_directory(): string
{
    $documentRoot = realpath((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''));
    $storageRoot = $documentRoot !== false ? dirname($documentRoot) : dirname(__DIR__, 2);
    return $storageRoot . DIRECTORY_SEPARATOR . 'car_connect_private' . DIRECTORY_SEPARATOR . 'owner_ids';
}

function owner_store_car_images(array $files, bool $required = true): array
{
    if (!$required && !$files) {
        return [];
    }
    if (!isset($files['name'], $files['tmp_name'], $files['error'], $files['size'])
        || !is_array($files['name']) || !is_array($files['tmp_name'])
        || !is_array($files['error']) || !is_array($files['size'])) {
        throw new RuntimeException('Choose between one and five car photos.');
    }
    if (count($files['name']) > 5) {
        throw new RuntimeException('You can upload up to five photos.');
    }

    $hasUpload = false;
    foreach ($files['error'] as $error) {
        if ((int) $error !== UPLOAD_ERR_NO_FILE) {
            $hasUpload = true;
            break;
        }
    }
    if (!$hasUpload && !$required) {
        return [];
    }

    $mimeExtensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $directory = __DIR__ . '/../uploads/cars';
    if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
        throw new RuntimeException('The photo upload directory is unavailable. Please contact support.');
    }

    $paths = [];
    try {
        foreach ($files['name'] as $index => $_originalName) {
            $error = (int) ($files['error'][$index] ?? UPLOAD_ERR_NO_FILE);
            if ($error === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            if ($error !== UPLOAD_ERR_OK) {
                throw new RuntimeException('A photo could not be uploaded. Please choose the photos again.');
            }

            $temporaryPath = (string) ($files['tmp_name'][$index] ?? '');
            $fileSize = (int) ($files['size'][$index] ?? 0);
            if ($temporaryPath === '' || !is_uploaded_file($temporaryPath) || $fileSize < 1 || $fileSize > 5 * 1024 * 1024) {
                throw new RuntimeException('Each photo must be smaller than 5 MB.');
            }

            $imageInfo = getimagesize($temporaryPath);
            if ($imageInfo === false || $imageInfo[0] > 10000 || $imageInfo[1] > 10000) {
                throw new RuntimeException('Upload valid image files only.');
            }

            $fileInfo = finfo_open(FILEINFO_MIME_TYPE);
            if ($fileInfo === false) {
                throw new RuntimeException('Photo validation is unavailable. Please contact support.');
            }
            $mimeType = finfo_file($fileInfo, $temporaryPath);
            finfo_close($fileInfo);
            if (!is_string($mimeType) || !isset($mimeExtensions[$mimeType])) {
                throw new RuntimeException('Photos must be JPG, PNG, or WebP images.');
            }

            $fileName = bin2hex(random_bytes(16)) . '.' . $mimeExtensions[$mimeType];
            $destination = $directory . DIRECTORY_SEPARATOR . $fileName;
            if (!move_uploaded_file($temporaryPath, $destination)) {
                throw new RuntimeException('A photo could not be saved. Please try again.');
            }
            $paths[] = 'uploads/cars/' . $fileName;
        }

        if (!$paths && $required) {
            throw new RuntimeException('Upload at least one car photo.');
        }
    } catch (Throwable $ex) {
        foreach ($paths as $path) {
            $savedFile = __DIR__ . '/../' . $path;
            if (is_file($savedFile)) {
                unlink($savedFile);
            }
        }
        throw $ex;
    }

    return $paths;
}

function owner_remove_uploaded_car_image(string $path): void
{
    if (!preg_match('#\Auploads/cars/[a-f0-9]{32}\.(jpg|png|webp)\z#', $path)) {
        return;
    }

    $absolutePath = __DIR__ . '/../' . $path;
    if (is_file($absolutePath) && !unlink($absolutePath)) {
        error_log('Unable to remove an owner-uploaded car image.');
    }
}
