<?php
declare(strict_types=1);

require_once __DIR__ . '/_helpers.php';

$user = require_role('owner');
owner_kyc_send_document((int) $user['id'], (string) ($_GET['doc'] ?? 'id_front'));
