<?php
declare(strict_types=1);

require_once __DIR__ . '/db_mysql.php';
require_once __DIR__ . '/redis.php';

requirePostRequest();

$input = readJsonOrPostInput();
$userEmail = strtolower(cleanString($input['email'] ?? ''));
$plainPassword = (string) ($input['password'] ?? '');

if ($userEmail === '' || $plainPassword === '') {
    sendJsonResponse(false, 'Email and password are required.', [], 422);
}

if (!isValidEmailAddress($userEmail)) {
    sendJsonResponse(false, 'Enter a valid email address.', [], 422);
}

$mysql = mysqlConnection();
$loginStatement = $mysql->prepare('SELECT id, full_name, email, password_hash FROM users WHERE email = :email LIMIT 1');
$loginStatement->execute(['email' => $userEmail]);
$user = $loginStatement->fetch();

if ($user === false || !password_verify($plainPassword, $user['password_hash'])) {
    sendJsonResponse(false, 'Invalid email or password.', [], 401);
}

$sessionToken = bin2hex(random_bytes(32));
$redis = redisConnection();
$redis->setex(sessionRedisKey($sessionToken), sessionTokenTtl(), (string) $user['id']);

sendJsonResponse(true, 'Login successful.', [
    'token' => $sessionToken,
    'user' => [
        'id' => (int) $user['id'],
        'full_name' => $user['full_name'],
        'email' => $user['email'],
    ],
], 200);
