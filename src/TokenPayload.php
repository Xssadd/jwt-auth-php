<?php

namespace App;

readonly class TokenPayload
{
    public function __construct(
        public string $username,
        public string $role,
        public int $iat, // Issued At
        public int $exp, // Expiration
        public ?string $jti = null // JWT ID (для отзыва токенов)
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            username: (string) $data['username'],
            role: (string) $data['role'],
            iat: (int) $data['iat'],
            exp: (int) $data['exp'],
            jti: $data['jti'] ?? null
        );
    }

    public function toArray(): array
    {
        return [
            'username' => $this->username,
            'role' => $this->role,
            'iat' => $this->iat,
            'exp' => $this->exp,
            'jti' => $this->jti,
        ];
    }
}