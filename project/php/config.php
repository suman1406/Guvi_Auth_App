<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Kolkata');

loadEnvironment(dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env');

function loadEnvironment(string $environmentFile): void
{
    if (!is_readable($environmentFile)) {
        return;
    }

    $lines = file($environmentFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return;
    }

    foreach ($lines as $line) {
        $trimmedLine = trim($line);

        if ($trimmedLine === '' || str_starts_with($trimmedLine, '#') || !str_contains($trimmedLine, '=')) {
            continue;
        }

        [$key, $value] = explode('=', $trimmedLine, 2);
        $key = trim($key);
        $value = trim($value);

        if ($key !== '' && getenv($key) === false) {
            putenv($key . '=' . $value);
            $_ENV[$key] = $value;
        }
    }
}

function configValue(string $key, ?string $default = null): ?string
{
    $value = getenv($key);
    return $value === false ? $default : $value;
}

function sessionTokenTtl(): int
{
    $ttl = (int) configValue('SESSION_TOKEN_TTL', '3600');
    return $ttl > 0 ? $ttl : 3600;
}

function sendJsonResponse(bool $success, string $message, array $payload = [], int $statusCode = 200): void
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    header('X-Content-Type-Options: nosniff');

    echo json_encode(
        array_merge(
            [
                'success' => $success,
                'message' => $message,
            ],
            $payload
        ),
        JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
    );
    exit;
}

function requirePostRequest(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        sendJsonResponse(false, 'Invalid request method.', [], 405);
    }
}

function requireGetRequest(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        sendJsonResponse(false, 'Invalid request method.', [], 405);
    }
}

function readJsonOrPostInput(): array
{
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';

    if (str_contains(strtolower($contentType), 'application/json')) {
        $rawInput = file_get_contents('php://input');
        $decodedInput = json_decode($rawInput ?: '', true);

        if (!is_array($decodedInput)) {
            sendJsonResponse(false, 'Invalid JSON request body.', [], 400);
        }

        return $decodedInput;
    }

    return $_POST;
}

function cleanString(?string $value): string
{
    return trim((string) $value);
}

function isValidEmailAddress(string $email): bool
{
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function isValidPassword(string $password): bool
{
    return strlen($password) >= 8;
}

function isValidContactNumber(string $contactNumber): bool
{
    return preg_match('/^[6-9][0-9]{9}$/', $contactNumber) === 1;
}

function isValidAge(int $age): bool
{
    return $age >= 1 && $age <= 120;
}

function isValidDateOfBirth(string $dateOfBirth): bool
{
    $date = DateTime::createFromFormat('Y-m-d', $dateOfBirth);
    $errors = DateTime::getLastErrors();

    if ($date === false || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
        return false;
    }

    $today = new DateTime('today');
    return $date <= $today;
}

function isValidProfilePhotoUrl(string $profilePhotoUrl): bool
{
    return $profilePhotoUrl === '' || filter_var($profilePhotoUrl, FILTER_VALIDATE_URL) !== false;
}

function normalizedProfilePayload(array $input): array
{
    return [
        'full_name' => cleanString($input['full_name'] ?? ''),
        'age' => filter_var($input['age'] ?? null, FILTER_VALIDATE_INT, ['options' => ['default' => 0]]),
        'date_of_birth' => cleanString($input['date_of_birth'] ?? ''),
        'contact_number' => cleanString($input['contact_number'] ?? ''),
        'address' => cleanString($input['address'] ?? ''),
        'bio' => cleanString($input['bio'] ?? ''),
        'profile_photo_url' => cleanString($input['profile_photo_url'] ?? ''),
    ];
}
