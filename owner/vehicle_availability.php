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
$availability = (string) ($_POST['availability'] ?? '');
if ($carId < 1 || !in_array($availability, ['available', 'unavailable'], true)) {
    flash_set('error', 'Choose a valid availability option.');
    redirect('owner/vehicles.php');
}

$car = db_one('SELECT id, brand, model FROM cars WHERE id = ? AND owner_id = ?', 'ii', [$carId, (int) $user['id']]);
if ($car === null) {
    flash_set('error', 'Vehicle not found.');
    redirect('owner/vehicles.php');
}

db_exec('UPDATE cars SET is_available = ? WHERE id = ?', 'ii', [$availability === 'available' ? 1 : 0, $carId]);
flash_set('success', $availability === 'available'
    ? $car['brand'] . ' ' . $car['model'] . ' is available for new bookings.'
    : $car['brand'] . ' ' . $car['model'] . ' is hidden from renters. Existing bookings are not affected.');
redirect('owner/vehicles.php');
