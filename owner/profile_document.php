<?php
declare(strict_types=1);

require_once __DIR__ . '/_helpers.php';

$user = require_role('owner');
$profile = db_one('SELECT id_document FROM owner_profiles WHERE user_id = ?', 'i', [(int) $user['id']]);
$fileName = (string) ($profile['id_document'] ?? '');
if (!preg_match('/\A[a-f0-9]{32}\.(jpg|png|webp)\z/', $fileName)) {
    http_response_code(404);
    exit;
}

$path = owner_private_document_directory() . DIRECTORY_SEPARATOR . $fileName;
if (!is_file($path)) {
    http_response_code(404);
    exit;
}

$fileInfo = finfo_open(FILEINFO_MIME_TYPE);
if ($fileInfo === false) {
    http_response_code(500);
    exit;
}
$mimeType = finfo_file($fileInfo, $path);
finfo_close($fileInfo);
if (!in_array($mimeType, ['image/jpeg', 'image/png', 'image/webp'], true)) {
    http_response_code(404);
    exit;
}

header('Content-Type: ' . $mimeType);
header('Content-Length: ' . (string) filesize($path));
header('Content-Disposition: inline; filename="owner-identification-image"');
header('Cache-Control: private, no-store, max-age=0');
header('X-Content-Type-Options: nosniff');
readfile($path);
