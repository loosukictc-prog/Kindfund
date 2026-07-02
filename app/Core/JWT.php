<?php
namespace App\Core;

use Firebase\JWT\JWT as FirebaseJWT;
use Firebase\JWT\Key;
use Exception;

class JWT {
    private static string $algo = 'HS256';

    public static function generate(array $payload, int $expiry = 0): string {
        $secret = $_ENV['JWT_SECRET'] ?? '';
        if (empty($secret) || str_contains($secret, 'CHANGE_THIS')) {
            throw new \RuntimeException('JWT_SECRET is not configured. Set a strong secret in .env');
        }
        $expiry  = $expiry ?: (int)($_ENV['JWT_EXPIRY'] ?? 3600);
        $payload = array_merge($payload, [
            'iat' => time(),
            'exp' => time() + $expiry,
            'jti' => bin2hex(random_bytes(16)),
        ]);
        return FirebaseJWT::encode($payload, $secret, self::$algo);
    }

    public static function generateRefresh(array $payload): string {
        $expiry = (int)($_ENV['JWT_REFRESH_EXPIRY'] ?? 604800);
        return self::generate($payload, $expiry);
    }

    public static function decode(string $token): object|null {
        try {
            $secret = $_ENV['JWT_SECRET'] ?? '';
            if (empty($secret)) return null;
            return FirebaseJWT::decode($token, new Key($secret, self::$algo));
        } catch (Exception $e) {
            return null;
        }
    }

    public static function verify(string $token): bool {
        return self::decode($token) !== null;
    }

    public static function payload(string $token): array {
        $decoded = self::decode($token);
        return $decoded ? (array)$decoded : [];
    }
}
