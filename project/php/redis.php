<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

function redisConnection(): Redis
{
    static $redis = null;

    if ($redis instanceof Redis) {
        return $redis;
    }

    if (!class_exists(Redis::class)) {
        sendJsonResponse(false, 'Redis PHP extension is not installed.', [], 500);
    }

    $redis = new Redis();

    try {
        $redis->connect(configValue('REDIS_HOST', '127.0.0.1'), (int) configValue('REDIS_PORT', '6379'), 2.5);

        $password = configValue('REDIS_PASSWORD', '');
        if ($password !== '') {
            $redis->auth($password);
        }

        $database = (int) configValue('REDIS_DATABASE', '0');
        if ($database > 0) {
            $redis->select($database);
        }
    } catch (RedisException $exception) {
        sendJsonResponse(false, 'Unable to connect to Redis.', [], 500);
    }

    return $redis;
}

function sessionRedisKey(string $sessionToken): string
{
    return 'session:' . $sessionToken;
}
