<?php

namespace App\Services;

use App\TokenPayload;
use App\TokenRepository;
use Exception;
use Firebase\JWT\ExpiredException;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Firebase\JWT\SignatureInvalidException;

class JwtService
{
    public function __construct(
        private readonly string $secret = 'YOUR_SECRET_KEY',
        private readonly string $algo = 'HS256',
        private readonly int $accessTtl = 900
    ) {}

    /**
     * Генерация Access Token
     */
    public function encode(string $username, string $role): string
    {
        $now = time();
        $payload = new TokenPayload(
            username: $username,
            role: $role,
            iat: $now,
            exp: $now + $this->accessTtl,
            jti: TokenRepository::createRefreshToker(16)
        );

        return JWT::encode($payload->toArray(), $this->secret, $this->algo);
    }

    /**
     * Декодирование и валидация
     * @throws Exception Если токен невалиден или истек
     */
    public function decode(string $token): TokenPayload
    {
        try {
            // Важно: Key объект предотвращает атаку с подменой алгоритма
            $decoded = JWT::decode($token, new Key($this->secret, $this->algo));

            return TokenPayload::fromArray((array) $decoded);

        } catch (ExpiredException $e) {
            throw new Exception('Token expired', 401);
        } catch (SignatureInvalidException $e) {
            throw new Exception('Invalid token signature', 401);
        } catch (\Throwable $e) {
            throw new Exception('Unauthorized', 401);
        }
    }
}