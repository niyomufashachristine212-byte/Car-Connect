<?php
declare(strict_types=1);

require_once __DIR__ . '/../include/functions.php';

function owner_context(): array
{
    $user = require_role('owner');
    $ownerId = (int) $user['id'];
    $profile = db_one('SELECT approval_status FROM owner_profiles WHERE user_id = ?', 'i', [$ownerId]);
    $profileStatus = $profile['approval_status'] ?? 'pending';
    $pendingCount = db_one(
        "SELECT COUNT(*) AS total
           FROM bookings b JOIN cars c ON c.id = b.car_id
          WHERE c.owner_id = ? AND b.status = 'pending'",
        'i',
        [$ownerId]
    );
    $notifications = db_all(
        "SELECT b.id, b.start_date, c.brand, c.model, u.full_name AS renter_name
           FROM bookings b
           JOIN cars c ON c.id = b.car_id
           JOIN users u ON u.id = b.renter_id
          WHERE c.owner_id = ? AND b.status = 'pending'
          ORDER BY b.created_at DESC LIMIT 5",
        'i',
        [$ownerId]
    );

    return [
        'user' => $user,
        'owner_id' => $ownerId,
        'profile_status' => $profileStatus,
        'can_manage_bookings' => $user['status'] === 'active' && $profileStatus === 'approved',
        'pending_count' => (int) ($pendingCount['total'] ?? 0),
        'notifications' => $notifications,
    ];
}

function owner_private_document_directory(): string
{
    $documentRoot = realpath((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''));
    $storageRoot = $documentRoot !== false ? dirname($documentRoot) : dirname(__DIR__, 2);
    return $storageRoot . DIRECTORY_SEPARATOR . 'car_connect_private' . DIRECTORY_SEPARATOR . 'owner_ids';
}
