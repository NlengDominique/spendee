<?php

namespace App\DTOs;

use App\Models\User;

class AuthResponseDTO
{
    public function __construct(
        public readonly bool $success,
        public readonly ?User $user = null,
        public readonly ?string $token = null,
        public readonly ?string $message = null,
        public readonly int $statusCode = 200
    ) {}

    public static function success(User $user, string $token, string $message = 'Success'): self
    {
        return new self(
            success: true,
            user: $user,
            token: $token,
            message: $message,
            statusCode: 200
        );
    }

    public static function failure(string $message, int $statusCode = 400): self
    {
        return new self(
            success: false,
            message: $message,
            statusCode: $statusCode
        );
    }

    public function toArray(): array
    {
        $response = [
            'success' => $this->success,
            'message' => $this->message,
        ];

        if ($this->user) {
            $response['user'] = $this->user->only(['id', 'name', 'email', 'mfa_enabled']);
        }

        if ($this->token) {
            $response['token'] = $this->token;
        }

        return $response;
    }
}