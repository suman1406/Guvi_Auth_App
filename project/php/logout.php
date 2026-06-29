<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

requirePostRequest();

$sessionToken = authenticatedSessionToken();
authenticatedUserId();

$redis = redisConnection();
$redis->del(sessionRedisKey($sessionToken));

sendJsonResponse(true, 'Logout successful.', [], 200);
