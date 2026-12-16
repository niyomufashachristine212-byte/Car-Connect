<?php
declare(strict_types=1);

require_once __DIR__ . '/db_config.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME, defined('DB_PORT') ? (int) DB_PORT : 3306);
mysqli_set_charset($conn, 'utf8mb4');
