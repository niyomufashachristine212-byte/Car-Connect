<?php
declare(strict_types=1);

require_once __DIR__ . '/../owner/_helpers.php';

require_role('admin');
owner_kyc_send_document((int) ($_GET['id'] ?? 0), (string) ($_GET['doc'] ?? 'id_front'));
