<?php

namespace App\Models;

class User
{
    public string $username;
    public string $password; // хэш пароля

    public static function authenticate(string $username, string $password): ?self
    {
        // В реальном проекте здесь запрос к базе и проверка хэша пароля
        if ($username === 'admin' && $password === '123') {
            $user = new self();
            $user->username = $username;
            $user->password = $password; // в реале хранить хэш
            return $user;
        }

        return null;
    }
}