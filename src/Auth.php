<?php
declare(strict_types=1);

final class Auth
{
    public static function user(): ?array
    {
        $header = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
        if (!preg_match('/Bearer\s+(.+)/i', $header, $match)) return null;
        $stmt = Database::connection()->prepare(
            'SELECT u.id,u.full_name,u.email,u.role,u.is_active FROM api_tokens t JOIN users u ON u.id=t.user_id WHERE t.token_hash=? AND t.expires_at>NOW() AND u.is_active=1'
        );
        $stmt->execute([hash('sha256', trim($match[1]))]);
        return $stmt->fetch() ?: null;
    }

    public static function requireUser(array $roles = []): array
    {
        $user = self::user();
        if (!$user) Api::json(null, 401, 'Authentication required.');
        if ($roles && !in_array($user['role'], $roles, true)) Api::json(null, 403, 'You are not allowed to perform this action.');
        return $user;
    }
}
