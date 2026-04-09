<?php
namespace CypherX\Controllers;
use CypherX\Config\{Database, JWT, Response};
use CypherX\Middleware\AuthMiddleware;
use CypherX\Models\User;

class AuthController
{
    public static function register(): void
    {
        $body = self::json();
        $errors = [];
        if (empty($body['name']))     $errors['name']     = 'Name is required';
        if (empty($body['email']))    $errors['email']    = 'Email is required';
        if (empty($body['password'])) $errors['password'] = 'Password is required';
        if (!empty($body['email']) && !filter_var($body['email'], FILTER_VALIDATE_EMAIL))
            $errors['email'] = 'Invalid email address';
        if (!empty($body['password']) && strlen($body['password']) < 8)
            $errors['password'] = 'Password must be at least 8 characters';
        if ($errors) Response::error('Validation failed', 422, $errors);
        if (User::emailExists($body['email']))
            Response::error('An account with this email already exists', 409);
        $userId = User::create($body);
        if (!$userId) Response::error('Failed to create account', 500);
        $user  = User::findById($userId);
        $token = self::issueToken($user);
        Response::success(['user' => self::safeUser($user), 'token' => $token], 'Account created successfully', 201);
    }

    public static function login(): void
    {
        $body = self::json();
        if (empty($body['email']) || empty($body['password']))
            Response::error('Email and password are required', 422);
        $user = User::findByEmail($body['email']);
        if (!$user || !password_verify($body['password'], $user['password_hash']))
            Response::error('Invalid email or password', 401);
        User::updateLastLogin($user['id']);
        $token = self::issueToken($user);
        Response::success(['user' => self::safeUser($user), 'token' => $token], 'Login successful');
    }

    public static function logout(): void
    {
        AuthMiddleware::handle();
        $token = JWT::fromHeader();
        Database::connection()
            ->prepare("DELETE FROM sessions WHERE token_hash = ?")
            ->execute([hash('sha256', $token)]);
        Response::success(null, 'Logged out successfully');
    }

    public static function me(): void
    {
        $session = AuthMiddleware::handle();
        $user    = User::findById($session['user_id']);
        if (!$user) Response::error('User not found', 404);
        Response::success(['user' => self::safeUser($user)]);
    }

    public static function refresh(): void
    {
        $session = AuthMiddleware::handle();
        $user    = User::findById($session['user_id']);
        if (!$user) Response::error('User not found', 404);
        $token = JWT::fromHeader();
        Database::connection()
            ->prepare("DELETE FROM sessions WHERE token_hash = ?")
            ->execute([hash('sha256', $token)]);
        $newToken = self::issueToken($user);
        Response::success(['token' => $newToken], 'Token refreshed');
    }

    private static function issueToken(array $user): string
    {
        $token     = JWT::encode(['sub'=>$user['id'],'role'=>$user['role'],'name'=>$user['name']]);
        $expiresAt = date('Y-m-d H:i:s', time() + (int)$_ENV['JWT_EXPIRY']);
        Database::connection()->prepare("
            INSERT INTO sessions (user_id,token_hash,ip_address,user_agent,expires_at)
            VALUES (?,?,?,?,?)
        ")->execute([
            $user['id'], hash('sha256', $token),
            $_SERVER['REMOTE_ADDR'] ?? null,
            $_SERVER['HTTP_USER_AGENT'] ?? null,
            $expiresAt,
        ]);
        return $token;
    }

    private static function safeUser(array $user): array
    { unset($user['password_hash']); return $user; }

    private static function json(): array
    {
        $data = json_decode(file_get_contents('php://input'), true);
        if (!is_array($data)) Response::error('Invalid JSON body', 400);
        return $data;
    }
}
