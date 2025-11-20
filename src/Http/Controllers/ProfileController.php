<?php

namespace App\Http\Controllers;

use App\JsonResponse;

class ProfileController
{
    public function show(): void
    {
        // Middleware уже отработал и положил user_id в $_REQUEST или контекст
        // В реальном проекте тут был бы запрос в БД: $userRepository->find($id)

        $username = $_REQUEST['username'] ?? null;
        $role = $_REQUEST['user_role'] ?? null;

        if (!$username) {
            // На всякий случай, если Middleware пропустил (чего быть не должно)
            JsonResponse::error('User context missing', 500);
        }

        JsonResponse::success([
            'username' => $username,
            'role' => $role,
            'features' => ['can_delete_users', 'can_view_logs']
        ]);
    }
}