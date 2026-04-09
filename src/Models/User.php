<?php
namespace CypherX\Models;
use CypherX\Config\Database;

class User
{
    public static function findByEmail(string $email): ?array
    {
        $stmt = Database::connection()->prepare(
            "SELECT * FROM users WHERE email = ? AND is_active = TRUE LIMIT 1");
        $stmt->execute([strtolower(trim($email))]);
        return $stmt->fetch() ?: null;
    }

    public static function findById(string $id): ?array
    {
        $stmt = Database::connection()->prepare(
            "SELECT id,name,email,role,phone,company,avatar_url,email_verified,last_login_at,created_at
             FROM users WHERE id = ? AND is_active = TRUE LIMIT 1");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public static function create(array $data): ?string
    {
        $stmt = Database::connection()->prepare("
            INSERT INTO users (name,email,password_hash,role,phone,company)
            VALUES (:name,:email,:password_hash,:role,:phone,:company) RETURNING id");
        $stmt->execute([
            ':name'          => trim($data['name']),
            ':email'         => strtolower(trim($data['email'])),
            ':password_hash' => password_hash($data['password'], PASSWORD_BCRYPT, ['cost'=>12]),
            ':role'          => $data['role'] ?? 'client',
            ':phone'         => $data['phone'] ?? null,
            ':company'       => $data['company'] ?? null,
        ]);
        return $stmt->fetchColumn() ?: null;
    }

    public static function updateLastLogin(string $id): void
    {
        Database::connection()
            ->prepare("UPDATE users SET last_login_at = NOW() WHERE id = ?")
            ->execute([$id]);
    }

    public static function emailExists(string $email): bool
    {
        $stmt = Database::connection()->prepare(
            "SELECT 1 FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([strtolower(trim($email))]);
        return (bool)$stmt->fetchColumn();
    }
}
