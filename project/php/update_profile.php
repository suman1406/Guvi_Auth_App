<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db_mongo.php';

requirePostRequest();

$userId = authenticatedUserId();
$input = readJsonOrPostInput();
$profile = normalizedProfilePayload($input);

if ($profile['full_name'] === '' || $profile['date_of_birth'] === '' || $profile['contact_number'] === '' || $profile['address'] === '' || $profile['bio'] === '') {
    sendJsonResponse(false, 'Full name, age, date of birth, contact number, address, and bio are required.', [], 422);
}

if (!isValidAge((int) $profile['age'])) {
    sendJsonResponse(false, 'Enter a valid age between 1 and 120.', [], 422);
}

if (!isValidDateOfBirth($profile['date_of_birth'])) {
    sendJsonResponse(false, 'Enter a valid date of birth.', [], 422);
}

if (!isValidContactNumber($profile['contact_number'])) {
    sendJsonResponse(false, 'Enter a valid 10-digit Indian contact number.', [], 422);
}

if (!isValidProfilePhotoUrl($profile['profile_photo_url'])) {
    sendJsonResponse(false, 'Enter a valid profile photo URL.', [], 422);
}

$manager = mongoDatabase();
$bulkWrite = new MongoDB\Driver\BulkWrite();
$now = date(DATE_ATOM);

$bulkWrite->update(
    ['user_id' => $userId],
    [
        '$set' => [
            'user_id' => $userId,
            'full_name' => $profile['full_name'],
            'age' => (int) $profile['age'],
            'date_of_birth' => $profile['date_of_birth'],
            'contact_number' => $profile['contact_number'],
            'address' => $profile['address'],
            'bio' => $profile['bio'],
            'profile_photo_url' => $profile['profile_photo_url'],
            'updated_at' => $now,
        ],
        '$setOnInsert' => [
            'created_at' => $now,
        ],
    ],
    ['upsert' => true, 'multi' => false]
);

try {
    $manager->executeBulkWrite(profileCollectionNamespace(), $bulkWrite);
} catch (Throwable $exception) {
    sendJsonResponse(false, 'Unable to update profile.', [], 500);
}

sendJsonResponse(true, 'Profile updated successfully.', [], 200);
