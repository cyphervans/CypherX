<?php
namespace CypherX\Config;
use Firebase\JWT\JWT as FirebaseJWT;
use Firebase\JWT\Key;
use Exception;

class JWT
{
    private static string $algo = 'HS256';

    public static function encode(array $payload): string
    {
        $payload['iat'] = time();
        $payload['exp'] = time() + (int)$_ENV['JWT_EXPIRY'];
        return FirebaseJWT::encode($payload, $_ENV['JWT_SECRET'], self::$algo);
    }

    public static function decode(string $token): ?object
    {
        try {
            return FirebaseJWT::decode($token, new Key($_ENV['JWT_SECRET'], self::$algo));
        } catch (Exception) {
            return null;
        }
    }

    public static function fromHeader(): ?string
    {
        $header = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
        if (str_starts_with($header, 'Bearer ')) {
            return substr($header, 7);
        }
        return null;
    }
}
