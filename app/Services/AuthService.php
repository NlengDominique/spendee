<?php

namespace App\Services;

use App\Contracts\AuthServiceInterface;
use App\Models\User;
use App\DTOs\LoginDTO;
use App\DTOs\RegisterDTO;
use App\DTOs\AuthResponseDTO;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Auth\Events\Registered;
use PragmaRX\Google2FA\Google2FA;

class AuthService implements AuthServiceInterface
{
    public function __construct(
        private readonly Google2FA $google2fa
    ) {}

    public function register(RegisterDTO $registerData): AuthResponseDTO
    {
        try {
            $user = User::create([
                'name' => $registerData->name,
                'email' => $registerData->email,
                'password' => Hash::make($registerData->password),
            ]);

            event(new Registered($user));

            return AuthResponseDTO::success(
                user: $user,
                token: '',
                message: 'Registration successful. Please check your email to verify your account.'
            );
        } catch (\Exception $e) {
            return AuthResponseDTO::failure('Registration failed: ' . $e->getMessage(), 500);
        }
    }

    public function login(LoginDTO $loginData): AuthResponseDTO
    {
        if (!Auth::attempt(['email' => $loginData->email, 'password' => $loginData->password])) {
            return AuthResponseDTO::failure('Invalid credentials', 401);
        }

        $user = Auth::user();

        if (!$user->hasVerifiedEmail()) {
            Auth::logout();
            return AuthResponseDTO::failure('Please verify your email before logging in', 403);
        }

        if ($user->mfa_enabled) {
            if (!$loginData->mfaCode) {
                Auth::logout();
                return AuthResponseDTO::failure('MFA code required', 422);
            }

            if (!$this->google2fa->verifyKey($user->mfa_secret, $loginData->mfaCode)) {
                Auth::logout();
                return AuthResponseDTO::failure('Invalid MFA code', 401);
            }
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return AuthResponseDTO::success($user, $token, 'Login successful');
    }

    public function logout(User $user): bool
    {
        return $user->tokens()->delete();
    }

    public function enableMfa(User $user): array
    {
        if ($user->mfa_enabled) {
            throw \App\Exceptions\MfaException::alreadyEnabled();
        }

        $secret = $this->google2fa->generateSecretKey();
        $user->update(['mfa_secret' => $secret]);

        $qrCodeUrl = $this->google2fa->getQRCodeUrl(
            config('app.name'),
            $user->email,
            $secret
        );

        return [
            'secret' => $secret,
            'qr_code_url' => $qrCodeUrl,
        ];
    }

    public function verifyMfa(User $user, string $code): bool
    {
        if ($user->mfa_enabled) {
            throw \App\Exceptions\MfaException::alreadyEnabled();
        }

        if (!$user->mfa_secret) {
            throw \App\Exceptions\MfaException::setupNotInitiated();
        }

        if (!$this->google2fa->verifyKey($user->mfa_secret, $code)) {
            throw \App\Exceptions\MfaException::invalidCode();
        }

        $user->update(['mfa_enabled' => true]);
        return true;
    }

    public function disableMfa(User $user, string $code): bool
    {
        if (!$user->mfa_enabled) {
            throw \App\Exceptions\MfaException::notEnabled();
        }

        if (!$this->google2fa->verifyKey($user->mfa_secret, $code)) {
            throw \App\Exceptions\MfaException::invalidCode();
        }

        $user->update([
            'mfa_enabled' => false,
            'mfa_secret' => null,
        ]);

        return true;
    }
}