<?php

namespace App;

use Predis\Client;

class TokenRepository
{
    private Client $redis;

    public function __construct()
    {
        // В реальном проекте конфиг берется из .env
        $this->redis = new Client([
            'scheme' => 'tcp',
            'host'   => 'redis',
            'port'   => 6379,
        ]);
    }

    public static function createRefreshToker($length = 32): ?string
    {
        return bin2hex(random_bytes($length));
    }

    /**
     * Сохраняем Refresh Token с привязкой к User ID
     * TTL ставим такой же, как и жизнь куки (30 дней)
     */
    public function saveRefreshToken(string $token, string $username, int $ttlSeconds): void
    {
        $key = "refresh_token:{$token}";
        $this->redis->setex($key, $ttlSeconds, $username);
    }

    /**
     * Проверка существования Refresh токена
     */
    public function findUserByRefreshToken(string $token): ?int
    {
        $username = $this->redis->get("refresh_token:{$token}");
        return $username ?: null;
    }

    /**
     * Удаление Refresh токена (при логауте)
     */
    public function deleteRefreshToken(string $token): void
    {
        $this->redis->del(["refresh_token:{$token}"]);
    }

    /**
     * BLACKLIST: Добавляем JTI (ID Access токена) в черный список.
     * Время жизни ключа = оставшееся время жизни токена.
     * Нет смысла хранить его вечно, если токен и так протухнет сам.
     */
    public function addToBlacklist(string $jti, int $expiresAt): void
    {
        $ttl = $expiresAt - time();
        if ($ttl > 0) {
            $this->redis->setex("blacklist:{$jti}", $ttl, 'revoked');
        }
    }

    /**
     * Проверка: не отозван ли токен?
     */
    public function isBlacklisted(string $jti): bool
    {
        return (bool)$this->redis->exists("blacklist:{$jti}");
    }
}