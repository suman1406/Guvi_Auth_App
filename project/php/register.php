<?php
declare(strict_types=1);

require_once __DIR__ . '/db_mysql.php';

requirePostRequest();

$input = readJsonOrPostInput();
$fullName = cleanString($input['full_name'] ?? '');
$userEmail = strtolower(cleanString($input['email'] ?? ''));
$plainPassword = (string) ($input['password'] ?? '');

if ($fullName === '' || $userEmail === '' || $plainPassword === '') {
    sendJsonResponse(false, 'Full name, email, and password are required.', [], 422);
}

if (!isValidEmailAddress($userEmail)) {
    sendJsonResponse(false, 'Enter a valid email address.', [], 422);
}

if (!isValidPassword($plainPassword)) {
    sendJsonResponse(false, 'Password must be at least 8 characters long.', [], 422);
}

$mysql = mysqlConnection();

$duplicateCheckStatement = $mysql->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
$duplicateCheckStatement->execute(['email' => $userEmail]);

if ($duplicateCheckStatement->fetch() !== false) {
    sendJsonResponse(false, 'Email already exists.', [], 409);
}

$hashedPassword = password_hash($plainPassword, PASSWORD_DEFAULT);

$insertUserStatement = $mysql->prepare(
    'INSERT INTO users (full_name, email, password_hash, created_at, updated_at)
     VALUES (:full_name, :email, :password_hash, NOW(), NOW())'
);

$insertUserStatement->execute([
    'full_name' => $fullName,
    'email' => $userEmail,
    'password_hash' => $hashedPassword,
]);

sendJsonResponse(true, 'Registration successful.', [], 201);
