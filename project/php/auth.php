<?php
declare(strict_types=1);

require_once __DIR__ . '/redis.php';

function authenticatedUserId(): int
{
    $sessionToken = authenticatedSessionToken();
    $redis = redisConnection();
    $userId = $redis->get(sessionRedisKey($sessionToken));

    if ($userId === false || !ctype_digit((string) $userId)) {
        sendJsonResponse(false, 'Invalid session.', [], 401);
    }

    $redis->expire(sessionRedisKey($sessionToken), sessionTokenTtl());

    return (int) $userId;
}

function authenticatedSessionToken(): string
{
    $sessionToken = cleanString($_SERVER['HTTP_X_SESSION_TOKEN'] ?? '');

    if ($sessionToken === '' || !preg_match('/^[a-f0-9]{64}$/', $sessionToken)) {
        sendJsonResponse(false, 'Invalid session.', [], 401);
    }

    return $sessionToken;
}
