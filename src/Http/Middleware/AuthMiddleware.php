<?php

namespace App\Http\Middleware;

use App\JsonResponse;
use App\Services\JwtService;
use App\TokenRepository;

readonly class AuthMiddleware
{
    public function __construct(
        private JwtService      $jwtService,
        private TokenRepository $tokenRepo,
    ) {}

    public function handle(): void
    {
        $headers = getallheaders();
        $authHeader = $headers['Authorization'] ?? '';

        if (!preg_match('/Bearer\s(\S+)/', $authHeader, $matches)) {
            //$this->unauthorized('Token not found');
            JsonResponse::error('Token not found', 401);
        }

        $jwt = $matches[1];

        try {
            $payload = $this->jwtService->decode($jwt);

            if ($payload->jti && $this->tokenRepo->isBlacklisted($payload->jti)) {
                JsonResponse::error('Token has been revoked', 401);
            }

            // Внедряем пользователя в глобальный контекст или Request объект
            // В реальном фреймворке это было бы $request->setUser($user);
            $_REQUEST['username'] = $payload->username;
            $_REQUEST['user_role'] = $payload->role;
            $_REQUEST['jti'] = $payload->jti; // Сохраняем JTI для логаута
            $_REQUEST['exp'] = $payload->exp; // Сохраняем время для логаута

        } catch (\Exception $e) {
          //  $this->unauthorized($e->getMessage());
            JsonResponse::error($e->getMessage(), 401);
        }
    }

//    private function unauthorized(string $message): void
//    {
//        header('HTTP/1.1 401 Unauthorized');
//        header('Content-Type: application/json');
//        echo json_encode(['error' => $message]);
//        exit;
//    }
}