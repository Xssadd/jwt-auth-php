<?php

namespace App\Http\Controllers;

use App\JsonResponse;
use App\Models\User;
use App\Services\CookieService;
use App\Services\JwtService;
use App\TokenRepository;

readonly class AuthController
{
    public function __construct(
        private JwtService      $jwtService,
        private TokenRepository $tokenRepo,
        private CookieService   $cookieService
    ) {}

    public function login(): void
    {
        // Получаем "сырые" данные
        $input = json_decode(file_get_contents('php://input'), true);

        $username = $input['username'] ?? '';
        $password = $input['password'] ?? '';

        // Валидация (в реальном проекте - отдельный Validation Service)
        $user = User::authenticate($username, $password);
        if (!$user) {
            JsonResponse::error('Invalid credentials', 401);
        }

        // Access Token (живет 15 мин) - отдаем в JSON
        $accessToken = $this->jwtService->encode($user->username, 'admin');

        // Генерация Refresh Token (криптостойкая строка)
        $refreshToken = TokenRepository::createRefreshToker();

        // --- REDIS: Сохраняем Refresh Token ---
        // Связываем токен с ID юзера на 30 дней
        $this->tokenRepo->saveRefreshToken($refreshToken, $user->username, 86400 * 30);

        // Установка куки
        $this->cookieService->setRefreshToken($refreshToken);

        JsonResponse::success([
            'access_token' => $accessToken,
            'token_type' => 'Bearer',
            'expires_in' => 900
        ]);
    }

    public function refresh(): void
    {
        // Получаем Refresh Token из HttpOnly Cookie
        $refreshToken = $this->cookieService->getRefreshToken();

        if (!$refreshToken) {
            JsonResponse::error('Refresh token not found', 401);
        }

        // Ищем токен в Redis (Валидация: существует и не протух)
        // Метод findUserIdByRefreshToken вернет ID, если токен есть в Redis
        $username = $this->tokenRepo->findUserByRefreshToken($refreshToken);

        if (!$username) {
            // Токен не найден (истек срок, был отозван, или фейк)
            // Важно: удаляем куку, чтобы клиент не слал мусор
            $this->cookieService->clearRefreshToken();
            JsonResponse::error('Invalid or expired refresh token', 401);
        }

        // --- REFRESH TOKEN ROTATION (Безопасность++) ---
        // Мы удаляем СТАРЫЙ Refresh токен. Он одноразовый!
        // Если хакер украл куку и использовал её, а потом настоящий юзер
        // попробует обновиться — токен уже не подойдет, и юзера выкинет (сигнал атаки).
        $this->tokenRepo->deleteRefreshToken($refreshToken);

        // Получаем данные юзера (Email, Role) из БД
        // В реальном проекте: $user = $userRepo->findById($userId);
        $username = 'admin';
        $role = 'admin';

        // Генерируем НОВУЮ пару токенов
        $newAccessToken = $this->jwtService->encode($username, $role);

        $newRefreshToken = TokenRepository::createRefreshToker();
        $this->tokenRepo->saveRefreshToken($newRefreshToken, $username, 86400 * 30);

        // Отдаем результат
        $this->cookieService->setRefreshToken($newRefreshToken);

        JsonResponse::success([
            'access_token' => $newAccessToken,
            'expires_in' => 900,
            'token_type' => 'Bearer'
        ]);
    }

    public function logout(): void
    {
        // Инвалидируем Refresh Token (чтобы нельзя было получить новый access)
        $refreshToken = $this->cookieService->getRefreshToken();
        if ($refreshToken) {
            $this->tokenRepo->deleteRefreshToken($refreshToken);
        }
        $this->cookieService->clearRefreshToken();

        // Инвалидируем текущий Access Token (Blacklist)
        // Данные берем из контекста, который заполнил AuthMiddleware
        $jti = $_REQUEST['jti'] ?? null;
        $exp = $_REQUEST['exp'] ?? null;

        if ($jti && $exp) {
            $this->tokenRepo->addToBlacklist($jti, (int)$exp);
        }

        JsonResponse::success(['message' => 'Logged out successfully']);
    }
}