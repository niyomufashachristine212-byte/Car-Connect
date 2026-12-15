<?php
declare(strict_types=1);

require_once __DIR__ . '/../owner/_helpers.php';

require_role('admin');
$profile = db_one('SELECT id_document FROM owner_profiles WHERE user_id = ?', 'i', [(int) ($_GET['id'] ?? 0)]);
$fileName = (string) ($profile['id_document'] ?? '');
if (!preg_match('/\A[a-f0-9]{32}\.(jpg|png|webp)\z/', $fileName)) {
    http_response_code(404);
    exit('No identification image.');
}

$path = owner_private_document_directory() . DIRECTORY_SEPARATOR . $fileName;
if (!is_file($path)) {
    http_response_code(404);
    exit('No identification image.');
}

$mimeType = (string) mime_content_type($path);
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
