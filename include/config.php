<?php
declare(strict_types=1);

define('APP_NAME', 'Car Connect');
define('APP_CURRENCY', 'RWF');
define('COMMISSION_RATE', 0.10); // share of each booking kept by the platform
define('FREE_CANCEL_HOURS', 48);   // paid bookings cancelled at least this long before pick-up are refunded in full
define('LATE_CANCEL_REFUND', 0.5); // share refunded for later cancellations (before the car is received)
define('SUPPORT_EMAIL', 'hello@carconnect.rw');
define('SUPPORT_PHONE', '+250 782 797 796');

// Work out the URL prefix of the project folder (so it runs from / or from /car_connect).
$__root = str_replace('\\', '/', (string) realpath(__DIR__ . '/..'));
$__doc  = str_replace('\\', '/', (string) realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
$__base = '';
if ($__doc !== '' && stripos($__root, $__doc) === 0) {
    $__base = substr($__root, strlen($__doc));
}
define('APP_URL', rtrim($__base, '/'));
unset($__root, $__doc, $__base);

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}
