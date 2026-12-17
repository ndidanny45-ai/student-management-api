<?php
declare(strict_types=1);

final class Api
{
    public static function json(mixed $data, int $status = 200, string $message = ''): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => $status < 400, 'message' => $message, 'data' => $data], JSON_UNESCAPED_UNICODE);
        exit;
    }

    public static function input(): array
    {
        $raw = file_get_contents('php://input') ?: '';
        $data = json_decode($raw, true);
        if (!is_array($data)) self::json(null, 400, 'Request body must be valid JSON.');
        return $data;
    }

    public static function requireFields(array $data, array $fields): void
    {
        foreach ($fields as $field) {
            if (!array_key_exists($field, $data) || trim((string)$data[$field]) === '') {
                self::json(['field' => $field], 422, "The {$field} field is required.");
            }
        }
    }

    public static function validateEmail(string $email): void
    {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) self::json(null, 422, 'A valid email address is required.');
    }
}
