<?php

namespace App\Contracts;

use App\Models\User;
use App\DTOs\LoginDTO;
use App\DTOs\RegisterDTO;
use App\DTOs\AuthResponseDTO;

interface AuthServiceInterface
{
    public function register(RegisterDTO $registerData): AuthResponseDTO;
    
    public function login(LoginDTO $loginData): AuthResponseDTO;
    
    public function logout(User $user): bool;
    
    public function enableMfa(User $user): array;
    
    public function verifyMfa(User $user, string $code): bool;
    
    public function disableMfa(User $user, string $code): bool;
}