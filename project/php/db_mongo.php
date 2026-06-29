<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

function mongoDatabase(): MongoDB\Driver\Manager
{
    static $manager = null;

    if ($manager instanceof MongoDB\Driver\Manager) {
        return $manager;
    }

    if (!class_exists(MongoDB\Driver\Manager::class)) {
        sendJsonResponse(false, 'MongoDB PHP extension is not installed.', [], 500);
    }

    try {
        $manager = new MongoDB\Driver\Manager(configValue('MONGODB_URI', 'mongodb://127.0.0.1:27017'));
    } catch (Throwable $exception) {
        sendJsonResponse(false, 'Unable to connect to MongoDB.', [], 500);
    }

    return $manager;
}

function profileCollectionNamespace(): string
{
    $database = configValue('MONGODB_DATABASE', 'guvi_profiles');
    $collection = configValue('MONGODB_PROFILE_COLLECTION', 'user_profiles');

    return $database . '.' . $collection;
}
