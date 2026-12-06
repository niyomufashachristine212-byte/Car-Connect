<?php
declare(strict_types=1);

require_once __DIR__ . '/_helpers.php';

function owner_store_car_images(array $files, bool $required = true): array
{
    if (!$required && !$files) {
        return [];
    }
    if (!isset($files['name'], $files['tmp_name'], $files['error'], $files['size'])
        || !is_array($files['name']) || !is_array($files['tmp_name'])
        || !is_array($files['error']) || !is_array($files['size'])) {
        if (!$required && !$files) {
            return [];
        }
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

    $mimeExtensions = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];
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

$ownerContext = owner_context();
$owner_require_active_account = $ownerContext['user']['status'] === 'active'
    && $ownerContext['profile_status'] !== 'rejected';
$categories = db_all('SELECT id, name FROM categories ORDER BY name');
$errors = [];
$old = [
    'category_id' => '',
    'brand' => '',
    'model' => '',
    'year' => '',
    'plate_no' => '',
    'transmission' => 'Automatic',
    'fuel' => 'Petrol',
    'seats' => '5',
    'price_per_day' => '',
    'location' => '',
    'description' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($old as $key => $_value) {
        if (isset($_POST[$key]) && is_scalar($_POST[$key])) {
            $old[$key] = trim((string) $_POST[$key]);
        }
    }

    if (!csrf_check()) {
        $errors[] = 'Your session expired. Please try again.';
    }
    if (!$owner_require_active_account) {
        $errors[] = 'Your owner account must be active and not rejected before you can submit a vehicle.';
    }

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
    } elseif (db_one('SELECT id FROM cars WHERE plate_no = ?', 's', [$plateNo])) {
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
    if (mb_strlen($old['description']) > 3000) {
        $errors[] = 'Keep the description under 3,000 characters.';
    }

    if (!$errors) {
        try {
            $imagePaths = owner_store_car_images($_FILES['images'] ?? []);
        } catch (RuntimeException $ex) {
            $errors[] = $ex->getMessage();
            $imagePaths = [];
        } catch (Throwable $ex) {
            error_log($ex->getMessage());
            $errors[] = 'A photo could not be processed. Please try again.';
            $imagePaths = [];
        }
    }

    if (!$errors) {
        mysqli_begin_transaction($conn);
        try {
            $carId = db_exec(
                "INSERT INTO cars
                    (owner_id, category_id, brand, model, year, plate_no, transmission, fuel, seats,
                     price_per_day, location, description, status, is_featured)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', 0)",
                'iississsiiss',
                [
                    $ownerContext['owner_id'],
                    (int) $old['category_id'],
                    $old['brand'],
                    $old['model'],
                    (int) $year,
                    $plateNo,
                    $old['transmission'],
                    $old['fuel'],
                    (int) $seats,
                    (int) $pricePerDay,
                    $old['location'],
                    $old['description'],
                ]
            );
            if ($carId < 1) {
                throw new RuntimeException('The vehicle listing could not be created.');
            }

            foreach ($imagePaths as $index => $imagePath) {
                db_exec(
                    'INSERT INTO car_images (car_id, file_path, is_primary) VALUES (?, ?, ?)',
                    'isi',
                    [$carId, $imagePath, $index === 0 ? 1 : 0]
                );
            }
            mysqli_commit($conn);
        } catch (Throwable $ex) {
            mysqli_rollback($conn);
            foreach ($imagePaths as $imagePath) {
                $savedFile = __DIR__ . '/../' . $imagePath;
                if (is_file($savedFile)) {
                    unlink($savedFile);
                }
            }
            error_log($ex->getMessage());
            $errors[] = 'The listing could not be saved. Please try again.';
        }
    }

    if (!$errors) {
        flash_set('success', 'Vehicle submitted. It will appear publicly after review.');
        redirect('owner/vehicles.php');
    }
}

$ownerTitle = 'Add a car';
$ownerActivePage = 'add_vehicle';
require __DIR__ . '/_layout_top.php';
?>
<section class="owner-welcome">
    <div>
        <p class="owner-eyebrow">NEW LISTING</p>
        <h2>Add your vehicle</h2>
        <p>Enter accurate details and upload clear photos of your car.</p>
    </div>
</section>

<?php if ($ownerContext['profile_status'] === 'pending'): ?>
    <div class="owner-verification">
        <?= icon('shield-check') ?>
        <div><b>Your owner verification is pending</b><p>You can submit this listing now. It will stay pending and will not be bookable until the required reviews are complete.</p></div>
    </div>
<?php endif; ?>

<?php if ($errors): ?>
    <div class="owner-form-errors" role="alert">
        <b>Please check the following:</b>
        <ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<?php if (!$owner_require_active_account): ?>
    <section class="owner-panel owner-empty-table">
        <span><?= icon('shield-check') ?></span>
        <b>Vehicle submission is unavailable</b>
        <p>Your owner account must be active and your profile must not be rejected.</p>
        <a class="btn btn-dark" href="<?= e(url('owner/dashboard.php')) ?>">Back to dashboard</a>
    </section>
<?php else: ?>
    <form class="owner-panel owner-upload-form" method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <div class="owner-form-grid">
            <label>Brand
                <input type="text" name="brand" maxlength="60" value="<?= e($old['brand']) ?>" placeholder="e.g. Toyota" required>
            </label>
            <label>Model
                <input type="text" name="model" maxlength="80" value="<?= e($old['model']) ?>" placeholder="e.g. RAV4" required>
            </label>
            <label>Year
                <input type="number" name="year" min="1950" max="<?= (int) date('Y') + 1 ?>" value="<?= e($old['year']) ?>" required>
            </label>
            <label>Registration plate
                <input type="text" name="plate_no" maxlength="20" value="<?= e($old['plate_no']) ?>" placeholder="e.g. RAE 123A" required>
            </label>
            <label>Category
                <select name="category_id" required>
                    <option value="">Choose category</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= (int) $category['id'] ?>" <?= (int) $old['category_id'] === (int) $category['id'] ? 'selected' : '' ?>><?= e($category['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Daily price (RWF)
                <input type="number" name="price_per_day" min="1" max="10000000" step="1000" value="<?= e($old['price_per_day']) ?>" required>
            </label>
            <label>Transmission
                <select name="transmission" required>
                    <?php foreach (['Automatic', 'Manual'] as $transmission): ?>
                        <option value="<?= e($transmission) ?>" <?= $old['transmission'] === $transmission ? 'selected' : '' ?>><?= e($transmission) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Fuel type
                <select name="fuel" required>
                    <?php foreach (['Petrol', 'Diesel', 'Hybrid', 'Electric'] as $fuel): ?>
                        <option value="<?= e($fuel) ?>" <?= $old['fuel'] === $fuel ? 'selected' : '' ?>><?= e($fuel) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Seats
                <input type="number" name="seats" min="1" max="60" value="<?= e($old['seats']) ?>" required>
            </label>
            <label>Location
                <input type="text" name="location" maxlength="80" value="<?= e($old['location']) ?>" placeholder="e.g. Kigali" required>
            </label>
            <label class="owner-upload-full">Photos (1-5, JPG/PNG/WebP, max 5 MB each)
                <input type="file" name="images[]" accept="image/jpeg,image/png,image/webp" multiple required>
            </label>
            <label class="owner-upload-full">Description
                <textarea name="description" rows="5" maxlength="3000" placeholder="Describe the condition and features of your vehicle."><?= e($old['description']) ?></textarea>
            </label>
        </div>
        <div class="owner-form-footer">
            <p>Listings start as pending and are hidden from renters until approved.</p>
            <button class="btn btn-dark" type="submit">Submit vehicle</button>
        </div>
    </form>
<?php endif; ?>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
