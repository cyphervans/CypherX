<?php
namespace CypherX\Middleware;
use CypherX\Config\{JWT, Database, Response};

class AuthMiddleware
{
    public static function handle(string $requiredRole = ''): array
    {
        $token = JWT::fromHeader();
        if (!$token) Response::error('No token provided. Please login.', 401);

        $payload = JWT::decode($token);
        if (!$payload) Response::error('Invalid or expired token. Please login again.', 401);

        $stmt = Database::connection()->prepare("
            SELECT s.id, u.id AS user_id, u.name, u.email, u.role, u.is_active
            FROM sessions s
            JOIN users u ON u.id = s.user_id
            WHERE s.token_hash = ? AND s.expires_at > NOW()
        ");
        $stmt->execute([hash('sha256', $token)]);
        $user = $stmt->fetch();

        if (!$user) Response::error('Session expired or logged out. Please login again.', 401);
        if (!$user['is_active']) Response::error('Your account has been deactivated.', 403);
        if ($requiredRole && $user['role'] !== $requiredRole)
            Response::error('Access denied. Insufficient permissions.', 403);

        return $user;
    }
}
