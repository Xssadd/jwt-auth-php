<?php

require '../vendor/autoload.php';

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ProfileController;
use App\Http\Middleware\AuthMiddleware;
use App\JsonResponse;
use App\Services\CookieService;
use App\Services\JwtService;
use App\TokenRepository;

$jwtService = new JwtService();
$cookieService = new CookieService();
$tokenRepository= new TokenRepository();
$authMiddleware = new AuthMiddleware($jwtService, $tokenRepository);

$authController = new AuthController($jwtService, $tokenRepository, $cookieService);
$profileController = new ProfileController();

// Простой роутер
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'];

try {
    switch ($uri) {
        case '/login':
            if ($method === 'POST') {
                $authController->login();
            } else {
                JsonResponse::error('Method not allowed', 405);
            }
            break;

        case '/logout':
            // Logout часто тоже делают POST, чтобы избежать CSRF при логауте через GET-ссылки
            if ($method === 'POST') {
                $authController->logout();
            }
            break;

        case '/profile':
            if ($method === 'GET') {
                //  Защита маршрута
                $authMiddleware->handle();
                // Выполнение логики
                $profileController->show();
            }
            break;

        default:
            JsonResponse::error('Not Found', 404);
    }
} catch (\Throwable $e) {
    // Глобальный перехват ошибок
    error_log($e->getMessage()); // Пишем в логи сервера
    JsonResponse::error('Internal Server Error', 500);
}