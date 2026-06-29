<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db_mongo.php';

requireGetRequest();

$userId = authenticatedUserId();
$manager = mongoDatabase();
$query = new MongoDB\Driver\Query(['user_id' => $userId], ['limit' => 1]);

try {
    $cursor = $manager->executeQuery(profileCollectionNamespace(), $query);
    $profileDocument = current($cursor->toArray());
} catch (Throwable $exception) {
    sendJsonResponse(false, 'Unable to fetch profile.', [], 500);
}

$profile = [
    'full_name' => '',
    'age' => '',
    'date_of_birth' => '',
    'contact_number' => '',
    'address' => '',
    'bio' => '',
    'profile_photo_url' => '',
];

if ($profileDocument !== false && $profileDocument !== null) {
    $profile = [
        'full_name' => (string) ($profileDocument->full_name ?? ''),
        'age' => isset($profileDocument->age) ? (int) $profileDocument->age : '',
        'date_of_birth' => (string) ($profileDocument->date_of_birth ?? ''),
        'contact_number' => (string) ($profileDocument->contact_number ?? ''),
        'address' => (string) ($profileDocument->address ?? ''),
        'bio' => (string) ($profileDocument->bio ?? ''),
        'profile_photo_url' => (string) ($profileDocument->profile_photo_url ?? ''),
    ];
}

sendJsonResponse(true, 'Profile fetched successfully.', ['profile' => $profile], 200);
