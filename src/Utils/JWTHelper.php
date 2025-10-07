<?php
namespace App\Utils;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class JWTHelper {
    private static $secret = 'ton_secret_très_complexe';

    public static function generateToken(array $data, int $expire = 3600): string {
        $payload = [
            'iat' => time(),
            'exp' => time() + $expire,
            'data' => $data
        ];
        return JWT::encode($payload, self::$secret, 'HS256');
    }

    public static function decodeToken(string $token) {
        try {
            return JWT::decode($token, new Key(self::$secret, 'HS256'));
        } catch (\Exception $e) {
            return null;
        }
    }
}