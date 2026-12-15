<?php
declare(strict_types=1);

require_once __DIR__ . '/_helpers.php';

$ownerContext = owner_context();
// Pending owners may submit listings (they stay hidden until reviewed); rejected owners may not.
$owner_require_active_account = $ownerContext['user']['status'] !== 'suspended'
    && $ownerContext['profile_status'] !== 'rejected';
$categories = db_all('SELECT id, name FROM categories ORDER BY name');
$errors = [];
$old = owner_vehicle_defaults();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old = owner_vehicle_from_post($old);

    if (!csrf_check()) {
        $errors[] = 'Your session expired. Please try again.';
    }
    if (!$owner_require_active_account) {
        $errors[] = 'Your owner profile was not approved, so you cannot submit vehicles. Please contact support.';
    }
    [$fieldErrors, $clean] = owner_validate_vehicle($old, $categories);
    $errors = array_merge($errors, $fieldErrors);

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
                     price_per_day, location, description, exterior_color, mileage_km, doors, engine, features,
                     insurance, pickup_address, min_days, status, is_featured)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', 0)",
                'iississsiisssiissssi',
                [
                    $ownerContext['owner_id'], $clean['category_id'], $clean['brand'], $clean['model'], $clean['year'],
                    $clean['plate_no'], $clean['transmission'], $clean['fuel'], $clean['seats'], $clean['price_per_day'],
                    $clean['location'], $clean['description'], $clean['exterior_color'], $clean['mileage_km'], $clean['doors'],
                    $clean['engine'], $clean['features'], $clean['insurance'], $clean['pickup_address'], $clean['min_days'],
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
            notify_admins('car', 'New vehicle to review', $clean['brand'] . ' ' . $clean['model'] . ' (' . $clean['plate_no'] . ') from ' . $ownerContext['user']['full_name'] . '.', 'admin/car.php?id=' . $carId);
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
        <p>Your owner profile was not approved. Update your profile or contact support.</p>
        <a class="btn btn-dark" href="<?= e(url('owner/dashboard.php')) ?>">Back to dashboard</a>
    </section>
<?php else: ?>
    <?php $vehicleFormMode = 'create'; require __DIR__ . '/_vehicle_form.php'; ?>
<?php endif; ?>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
