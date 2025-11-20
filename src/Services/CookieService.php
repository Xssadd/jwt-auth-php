<?php

namespace App\Services;

class CookieService
{
    public function setRefreshToken(string $token): void
    {
        setcookie(
            'refresh_token',
            $token,
            [
                'expires' => time() + 86400 * 30, // 30 дней
                'path' => '/',
                'domain' => '', // Укажите ваш домен
                'secure' => true, // Обязательно true для HTTPS
                'httponly' => true, // JS не имеет доступа (защита от XSS)
                'samesite' => 'Strict' // Защита от CSRF
            ]
        );
    }

    public function clearRefreshToken(): void
    {
        setcookie('refresh_token', '', [
            'expires' => time() - 3600,
            'path' => '/',
            'httponly' => true
        ]);
    }

    public function getRefreshToken(): ?string
    {
        return $_COOKIE['refresh_token'] ?? null;
    }
}