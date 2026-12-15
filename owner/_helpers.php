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
          WHERE c.owner_id = ? AND b.status IN ('pending','return_requested')",
        'i',
        [$ownerId]
    );
    return [
        'user' => $user,
        'owner_id' => $ownerId,
        'profile_status' => $profileStatus,
        'can_manage_bookings' => $user['status'] === 'active' && $profileStatus === 'approved',
        'pending_count' => (int) ($pendingCount['total'] ?? 0),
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


/** Quick actions for one booking row in the owner tables. */
function owner_booking_actions(array $booking, bool $canManage, string $back): string
{
    $id = (int) $booking['id'];
    $form = static function (string $decision, string $label, string $class) use ($id, $back): string {
        return '<form method="post" action="' . e(url('owner/booking_action.php')) . '">' . csrf_field()
            . '<input type="hidden" name="booking_id" value="' . $id . '">'
            . '<input type="hidden" name="decision" value="' . e($decision) . '">'
            . '<input type="hidden" name="back" value="' . e($back) . '">'
            . '<button class="btn ' . e($class) . ' btn-sm" type="submit">' . e($label) . '</button></form>';
    };
    $manage = '<a class="owner-view-link" href="' . e(url('owner/booking.php?id=' . $id)) . '">Manage</a>';
    if (!$canManage) {
        return $manage;
    }
    $html = match ($booking['status']) {
        'pending' => $form('accept', 'Approve', 'btn-accent') . $form('reject', 'Decline', 'btn-ghost'),
        'paid' => $booking['start_date'] <= date('Y-m-d') ? $form('handover', 'Hand over', 'btn-accent') : '',
        'active', 'return_requested' => $form('confirm_return', 'Confirm return', 'btn-accent'),
        default => '',
    };
    return '<div class="owner-request-actions">' . $html . $manage . '</div>';
}

/** Empty values for the vehicle form. */
function owner_vehicle_defaults(): array
{
    return [
        'category_id' => '', 'brand' => '', 'model' => '', 'year' => '', 'plate_no' => '',
        'transmission' => 'Automatic', 'fuel' => 'Petrol', 'seats' => '5', 'price_per_day' => '',
        'location' => '', 'description' => '',
        'exterior_color' => '', 'mileage_km' => '', 'doors' => '4', 'engine' => '', 'features' => '',
        'insurance' => '', 'pickup_address' => '', 'min_days' => '1',
    ];
}

/** Copy the posted vehicle fields into $old (trimmed strings only). */
function owner_vehicle_from_post(array $old): array
{
    foreach ($old as $key => $_value) {
        if ($key !== 'features' && isset($_POST[$key]) && is_scalar($_POST[$key])) {
            $old[$key] = trim((string) $_POST[$key]);
        }
    }
    // Ticked feature boxes, kept only if they are known options.
    $ticked = is_array($_POST['features'] ?? null) ? array_map('strval', $_POST['features']) : [];
    $old['features'] = implode(',', array_values(array_intersect(array_keys(car_feature_options()), $ticked)));
    return $old;
}

/**
 * Validate the vehicle form. Returns [errors, clean values ready for the database].
 * $exceptCarId lets the car being edited keep its own plate number.
 */
function owner_validate_vehicle(array $old, array $categories, int $exceptCarId = 0): array
{
    $errors = [];
    $categoryIds = array_map(static fn(array $category): int => (int) $category['id'], $categories);
    if (!in_array((int) $old['category_id'], $categoryIds, true)) {
        $errors[] = 'Choose a valid vehicle category.';
    }
    if ($old['brand'] === '' || mb_strlen($old['brand']) > 60) {
        $errors[] = 'Enter a vehicle brand (up to 60 characters).';
    }
    if ($old['model'] === '' || mb_strlen($old['model']) > 80) {
        $errors[] = 'Enter a vehicle model (up to 80 characters).';
    }
    $year = filter_var($old['year'], FILTER_VALIDATE_INT);
    if ($year === false || $year < 1950 || $year > (int) date('Y') + 1) {
        $errors[] = 'Enter a valid model year.';
    }
    $plateNo = mb_strtoupper(trim($old['plate_no']));
    if ($plateNo === '' || mb_strlen($plateNo) > 20 || !preg_match('/^[A-Z0-9 -]+$/', $plateNo)) {
        $errors[] = 'Enter a valid registration plate.';
    } elseif (db_one('SELECT id FROM cars WHERE plate_no = ? AND id <> ?', 'si', [$plateNo, $exceptCarId])) {
        $errors[] = 'That registration plate is already listed.';
    }
    if (!in_array($old['transmission'], ['Automatic', 'Manual'], true)) {
        $errors[] = 'Choose a valid transmission type.';
    }
    if (!in_array($old['fuel'], ['Petrol', 'Diesel', 'Hybrid', 'Electric'], true)) {
        $errors[] = 'Choose a valid fuel type.';
    }
    $seats = filter_var($old['seats'], FILTER_VALIDATE_INT);
    if ($seats === false || $seats < 1 || $seats > 60) {
        $errors[] = 'Enter a valid number of seats.';
    }
    $pricePerDay = filter_var($old['price_per_day'], FILTER_VALIDATE_INT);
    if ($pricePerDay === false || $pricePerDay < 1 || $pricePerDay > 10000000) {
        $errors[] = 'Enter a valid daily price in RWF.';
    }
    if ($old['location'] === '' || mb_strlen($old['location']) > 80) {
        $errors[] = 'Enter the vehicle location (up to 80 characters).';
    }
    if (mb_strlen($old['description']) < 30 || mb_strlen($old['description']) > 3000) {
        $errors[] = 'Describe the vehicle and its condition (30 to 3,000 characters).';
    }
    if ($old['exterior_color'] === '' || mb_strlen($old['exterior_color']) > 30) {
        $errors[] = 'Enter the exterior colour (up to 30 characters).';
    }
    $mileage = filter_var($old['mileage_km'], FILTER_VALIDATE_INT);
    if ($mileage === false || $mileage < 0 || $mileage > 2000000) {
        $errors[] = 'Enter the mileage in kilometres.';
    }
    $doors = filter_var($old['doors'], FILTER_VALIDATE_INT);
    if ($doors === false || $doors < 2 || $doors > 6) {
        $errors[] = 'Enter the number of doors (2 to 6).';
    }
    if (!preg_match('/^[0-9A-Za-z .\-]{2,30}$/', $old['engine'])) {
        $errors[] = 'Enter the engine size, e.g. 2.0L or 1500cc.';
    }
    if (!in_array($old['insurance'], ['comprehensive', 'third_party'], true)) {
        $errors[] = 'Choose the insurance cover of the vehicle.';
    }
    if (mb_strlen($old['pickup_address']) < 5 || mb_strlen($old['pickup_address']) > 190) {
        $errors[] = 'Enter the pick-up address (5 to 190 characters).';
    }
    $minDays = filter_var($old['min_days'], FILTER_VALIDATE_INT);
    if ($minDays === false || $minDays < 1 || $minDays > 30) {
        $errors[] = 'Minimum rental must be between 1 and 30 days.';
    }
    if ($old['features'] === '') {
        $errors[] = 'Tick at least one feature or equipment item the vehicle has.';
    }

    return [$errors, [
        'category_id' => (int) $old['category_id'],
        'brand' => $old['brand'],
        'model' => $old['model'],
        'year' => (int) $year,
        'plate_no' => $plateNo,
        'transmission' => $old['transmission'],
        'fuel' => $old['fuel'],
        'seats' => (int) $seats,
        'price_per_day' => (int) $pricePerDay,
        'location' => $old['location'],
        'description' => $old['description'],
        'exterior_color' => $old['exterior_color'],
        'mileage_km' => (int) $mileage,
        'doors' => (int) $doors,
        'engine' => $old['engine'],
        'features' => $old['features'],
        'insurance' => $old['insurance'],
        'pickup_address' => $old['pickup_address'],
        'min_days' => (int) $minDays,
    ]];
}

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

/* ------------------------------------------------------------- KYC */

function owner_kyc_defaults(): array
{
    return ['id_type' => '', 'national_id' => '', 'date_of_birth' => '', 'district' => '', 'address' => ''];
}

/** Read KYC text fields from the POST body into $kyc. */
function owner_kyc_from_post(array $kyc): array
{
    foreach ($kyc as $key => $_value) {
        if (isset($_POST[$key]) && is_scalar($_POST[$key])) {
            $kyc[$key] = trim((string) $_POST[$key]);
        }
    }
    if ($kyc['id_type'] === 'national_id') {
        $kyc['national_id'] = preg_replace('/\s+/', '', $kyc['national_id']);
    } else {
        $kyc['national_id'] = mb_strtoupper($kyc['national_id']);
    }
    return $kyc;
}

function owner_validate_kyc(array $kyc): array
{
    $errors = [];
    if (!in_array($kyc['id_type'], ['national_id', 'passport'], true)) {
        $errors[] = 'Choose your identification type (national ID or passport).';
    } elseif ($kyc['id_type'] === 'national_id' && !preg_match('/^\d{16}$/', $kyc['national_id'])) {
        $errors[] = 'A Rwandan national ID number has 16 digits.';
    } elseif ($kyc['id_type'] === 'passport' && !preg_match('/^[A-Z0-9]{6,20}$/', $kyc['national_id'])) {
        $errors[] = 'Enter a valid passport number (6 to 20 letters or digits).';
    }
    if (!valid_date($kyc['date_of_birth'])) {
        $errors[] = 'Enter your date of birth.';
    } else {
        $age = (new DateTimeImmutable($kyc['date_of_birth']))->diff(new DateTimeImmutable('today'))->y;
        if ($age < 18 || $age > 100) {
            $errors[] = 'Car owners must be at least 18 years old.';
        }
    }
    if (!in_array($kyc['district'], rwanda_districts(), true)) {
        $errors[] = 'Choose your district.';
    }
    if (mb_strlen($kyc['address']) < 5 || mb_strlen($kyc['address']) > 190) {
        $errors[] = 'Enter your home address: sector, cell and street (5 to 190 characters).';
    }
    return $errors;
}

/** Which KYC images a submission needs: [field => label]. */
function owner_kyc_image_fields(string $idType): array
{
    $fields = ['id_front' => $idType === 'passport' ? 'passport photo page' : 'front of your ID'];
    if ($idType !== 'passport') {
        $fields['id_back'] = 'back of your ID';
    }
    $fields['selfie'] = 'selfie holding your ID';
    return $fields;
}

/** Database column for each KYC image field. */
function owner_kyc_column(string $field): string
{
    return ['id_front' => 'id_document', 'id_back' => 'id_document_back', 'selfie' => 'selfie_document'][$field];
}

/** Remove private KYC files written during a request that then failed. */
function owner_kyc_discard(array $uploads): void
{
    foreach ($uploads as $upload) {
        if ($upload !== null && is_file($upload['absolute'])) {
            unlink($upload['absolute']);
        }
    }
}

/** Stream one private KYC image (doc = id_front|id_back|selfie) for an owner, or 404. */
function owner_kyc_send_document(int $ownerId, string $doc): never
{
    if (!in_array($doc, ['id_front', 'id_back', 'selfie'], true)) {
        $doc = 'id_front';
    }
    $column = owner_kyc_column($doc);
    $profile = db_one("SELECT {$column} AS file FROM owner_profiles WHERE user_id = ?", 'i', [$ownerId]);
    $fileName = (string) ($profile['file'] ?? '');
    $path = owner_private_document_directory() . DIRECTORY_SEPARATOR . $fileName;
    if (!preg_match('/\A[a-f0-9]{32}\.(jpg|png|webp)\z/', $fileName) || !is_file($path)) {
        http_response_code(404);
        exit('Document not found.');
    }
    $mimeType = (string) mime_content_type($path);
    if (!in_array($mimeType, ['image/jpeg', 'image/png', 'image/webp'], true)) {
        http_response_code(404);
        exit;
    }
    header('Content-Type: ' . $mimeType);
    header('Content-Length: ' . (string) filesize($path));
    header('Content-Disposition: inline; filename="kyc-' . $doc . '"');
    header('Cache-Control: private, no-store, max-age=0');
    header('X-Content-Type-Options: nosniff');
    readfile($path);
    exit;
}
