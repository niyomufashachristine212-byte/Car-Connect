<?php
declare(strict_types=1);

require_once __DIR__ . '/_helpers.php';

$ownerContext = owner_context();
$ownerId = $ownerContext['owner_id'];
$carId = (int) ($_GET['id'] ?? 0);
$car = $carId > 0 ? db_one('SELECT * FROM cars WHERE id = ? AND owner_id = ?', 'ii', [$carId, $ownerId]) : null;
if ($car === null) {
    flash_set('error', 'Vehicle not found.');
    redirect('owner/vehicles.php');
}

$categories = db_all('SELECT id, name FROM categories ORDER BY name');
$existingImages = db_all('SELECT id, file_path, is_primary FROM car_images WHERE car_id = ? ORDER BY is_primary DESC, id', 'i', [$carId]);
$errors = [];
$old = owner_vehicle_defaults();
foreach ($old as $key => $_value) {
    $old[$key] = (string) ($car[$key] ?? '');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old = owner_vehicle_from_post($old);
    if (!csrf_check()) {
        $errors[] = 'Your session expired. Please try again.';
    }
    if ($ownerContext['profile_status'] === 'rejected') {
        $errors[] = 'Your owner profile was not approved, so you cannot edit vehicles. Please contact support.';
    }
    [$fieldErrors, $clean] = owner_validate_vehicle($old, $categories, $carId);
    $errors = array_merge($errors, $fieldErrors);

    $existingIds = array_map(static fn(array $image): int => (int) $image['id'], $existingImages);
    $removeIds = array_values(array_intersect(
        $existingIds,
        array_map('intval', is_array($_POST['remove_images'] ?? null) ? $_POST['remove_images'] : [])
    ));
    $newCount = 0;
    foreach ((array) ($_FILES['images']['error'] ?? []) as $error) {
        $newCount += (int) $error !== UPLOAD_ERR_NO_FILE ? 1 : 0;
    }
    $remaining = count($existingIds) - count($removeIds);
    if ($remaining + $newCount < 1) {
        $errors[] = 'Keep or upload at least one photo.';
    } elseif ($remaining + $newCount > 5) {
        $errors[] = 'A vehicle can have up to five photos. Remove some before adding more.';
    }

    $newPaths = [];
    if (!$errors) {
        try {
            $newPaths = owner_store_car_images($_FILES['images'] ?? [], false);
        } catch (RuntimeException $ex) {
            $errors[] = $ex->getMessage();
        } catch (Throwable $ex) {
            error_log($ex->getMessage());
            $errors[] = 'A photo could not be processed. Please try again.';
        }
    }

    if (!$errors) {
        $significant = $newPaths || $removeIds;
        foreach (['brand', 'model', 'year', 'plate_no', 'category_id'] as $key) {
            if ((string) $clean[$key] !== (string) $car[$key]) {
                $significant = true;
            }
        }
        $newStatus = $car['status'];
        if ($car['status'] === 'rejected' || ($car['status'] === 'approved' && $significant)) {
            $newStatus = 'pending';
        }

        $removedPaths = [];
        mysqli_begin_transaction($conn);
        try {
            db_exec(
                'UPDATE cars SET category_id = ?, brand = ?, model = ?, year = ?, plate_no = ?, transmission = ?, fuel = ?,
                        seats = ?, price_per_day = ?, location = ?, description = ?, exterior_color = ?, mileage_km = ?,
                        doors = ?, engine = ?, features = ?, insurance = ?, pickup_address = ?, min_days = ?, status = ?
                  WHERE id = ? AND owner_id = ?',
                'ississsiisssiissssisii',
                [$clean['category_id'], $clean['brand'], $clean['model'], $clean['year'], $clean['plate_no'], $clean['transmission'],
                 $clean['fuel'], $clean['seats'], $clean['price_per_day'], $clean['location'], $clean['description'],
                 $clean['exterior_color'], $clean['mileage_km'], $clean['doors'], $clean['engine'], $clean['features'],
                 $clean['insurance'], $clean['pickup_address'], $clean['min_days'], $newStatus, $carId, $ownerId]
            );
            foreach ($existingImages as $image) {
                if (in_array((int) $image['id'], $removeIds, true)) {
                    db_exec('DELETE FROM car_images WHERE id = ? AND car_id = ?', 'ii', [(int) $image['id'], $carId]);
                    $removedPaths[] = $image['file_path'];
                }
            }
            foreach ($newPaths as $path) {
                db_exec('INSERT INTO car_images (car_id, file_path, is_primary) VALUES (?, ?, 0)', 'is', [$carId, $path]);
            }
            // Make sure exactly one photo is the main one.
            if (!db_one('SELECT id FROM car_images WHERE car_id = ? AND is_primary = 1', 'i', [$carId])) {
                db_exec('UPDATE car_images SET is_primary = 1 WHERE car_id = ? ORDER BY id LIMIT 1', 'i', [$carId]);
            }
            if ($newStatus === 'pending' && $car['status'] !== 'pending') {
                notify_admins('car', 'Edited vehicle to review', $clean['brand'] . ' ' . $clean['model'] . ' (' . $clean['plate_no'] . ') was changed by ' . $ownerContext['user']['full_name'] . '.', 'admin/car.php?id=' . $carId);
            }
            mysqli_commit($conn);
        } catch (Throwable $ex) {
            mysqli_rollback($conn);
            foreach ($newPaths as $path) {
                owner_remove_uploaded_car_image($path);
            }
            if ($ex instanceof mysqli_sql_exception && $ex->getCode() === 1062) {
                $errors[] = 'That registration plate is already listed.';
            } else {
                error_log($ex->getMessage());
                $errors[] = 'The vehicle could not be saved. Please try again.';
            }
        }

        if (!$errors) {
            foreach ($removedPaths as $path) {
                owner_remove_uploaded_car_image($path);
            }
            flash_set('success', $newStatus === 'pending' && $car['status'] !== 'pending'
                ? 'Changes saved. The listing will be visible again after review.'
                : 'Changes saved.');
            redirect('owner/vehicle.php?id=' . $carId);
        }
    }
}

$ownerTitle = 'Edit vehicle';
$ownerActivePage = 'vehicles';
require __DIR__ . '/_layout_top.php';
?>
<section class="owner-welcome">
    <div>
        <p class="owner-eyebrow">EDIT LISTING</p>
        <h2><?= e($car['brand'] . ' ' . $car['model']) ?></h2>
        <p>Update the details, price and photos of your vehicle.</p>
    </div>
    <a class="btn btn-ghost" href="<?= e(url('owner/vehicle.php?id=' . $carId)) ?>">Cancel</a>
</section>

<?php if ($errors): ?>
    <div class="owner-form-errors" role="alert">
        <b>Please check the following:</b>
        <ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<?php $vehicleFormMode = 'edit'; require __DIR__ . '/_vehicle_form.php'; ?>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
