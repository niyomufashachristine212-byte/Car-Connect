<?php
declare(strict_types=1);

require_once __DIR__ . '/_helpers.php';

$user = require_role('owner');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('owner/vehicles.php');
}
if (!csrf_check()) {
    flash_set('error', 'Your session expired. Please try again.');
    redirect('owner/vehicles.php');
}

$carId = (int) ($_POST['car_id'] ?? 0);
$images = [];
mysqli_begin_transaction($conn);
try {
    $car = db_one('SELECT id FROM cars WHERE id = ? AND owner_id = ? FOR UPDATE', 'ii', [$carId, (int) $user['id']]);
    if ($car === null) {
        throw new RuntimeException('Vehicle not found.');
    }
    if (db_one('SELECT id FROM bookings WHERE car_id = ? LIMIT 1', 'i', [$carId])) {
        throw new RuntimeException('Vehicles with booking history cannot be deleted. Set the vehicle as unavailable instead.');
    }
    $images = array_column(db_all('SELECT file_path FROM car_images WHERE car_id = ?', 'i', [$carId]), 'file_path');
    db_exec('DELETE FROM cars WHERE id = ?', 'i', [$carId]);
    mysqli_commit($conn);
} catch (RuntimeException $ex) {
    mysqli_rollback($conn);
    flash_set('error', $ex->getMessage());
    redirect('owner/vehicles.php');
} catch (Throwable $ex) {
    mysqli_rollback($conn);
    error_log($ex->getMessage());
    flash_set('error', 'The vehicle could not be deleted. Please try again.');
    redirect('owner/vehicles.php');
}

foreach ($images as $path) {
    owner_remove_uploaded_car_image($path); // only removes files in uploads/cars/
}
flash_set('success', 'Vehicle deleted.');
redirect('owner/vehicles.php');
