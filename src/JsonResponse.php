<?php

namespace App;

class JsonResponse
{
    public static function success(mixed $data = null, int $status = 200): void
    {
        self::send(['data' => $data, 'success' => true], $status);
    }

    public static function error(string $message, int $status = 400, array $errors = []): void
    {
        $payload = ['error' => $message, 'success' => false];
        if (!empty($errors)) {
            $payload['details'] = $errors;
        }

        self::send($payload, $status);
    }

    private static function send(array $payload, int $status): void
    {
        // Очищаем буфер вывода, чтобы не попали лишние пробелы/варнинги
        if (ob_get_length()) ob_clean();

        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');

        echo json_encode($payload, JSON_THROW_ON_ERROR);
        exit;
    }
}