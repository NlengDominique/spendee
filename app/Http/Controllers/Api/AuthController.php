<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterRequest;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\MfaRequest;
use App\Http\Resources\UserResource;
use App\Services\AuthService;
use App\DTOs\RegisterDTO;
use App\DTOs\LoginDTO;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class AuthController extends Controller
{
    public function __construct(
        private readonly AuthService $authService
    ) {}

    /**
     * Register a new user.
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        $registerData = RegisterDTO::fromRequest($request->validated());
        $result = $this->authService->register($registerData);

        return response()->json($result->toArray(), $result->statusCode);
    }

    /**
     * Authenticate user and return token.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $loginData = LoginDTO::fromRequest($request->validated());
        $result = $this->authService->login($loginData);

        return response()->json($result->toArray(), $result->statusCode);
    }

    /**
     * Logout user and revoke tokens.
     */
    public function logout(Request $request): JsonResponse
    {
        $this->authService->logout($request->user());

        return response()->json([
            'success' => true,
            'message' => 'Logged out successfully'
        ]);
    }

    /**
     * Get authenticated user information.
     */
    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => new UserResource($request->user()),
            'message' => 'User information retrieved successfully'
        ]);
    }

    /**
     * Enable Multi-Factor Authentication.
     */
    public function enableMfa(Request $request): JsonResponse
    {
        try {
            $mfaData = $this->authService->enableMfa($request->user());

            return response()->json([
                'success' => true,
                'data' => $mfaData,
                'message' => 'Scan the QR code with your authenticator app and verify with a code to enable MFA'
            ]);
        } catch (\App\Exceptions\MfaException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], $e->getCode());
        }
    }

    /**
     * Verify and enable Multi-Factor Authentication.
     */
    public function verifyMfa(MfaRequest $request): JsonResponse
    {
        try {
            $this->authService->verifyMfa($request->user(), $request->mfa_code);

            return response()->json([
                'success' => true,
                'message' => 'MFA enabled successfully'
            ]);
        } catch (\App\Exceptions\MfaException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], $e->getCode());
        }
    }

    /**
     * Disable Multi-Factor Authentication.
     */
    public function disableMfa(MfaRequest $request): JsonResponse
    {
        try {
            $this->authService->disableMfa($request->user(), $request->mfa_code);

            return response()->json([
                'success' => true,
                'message' => 'MFA disabled successfully'
            ]);
        } catch (\App\Exceptions\MfaException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], $e->getCode());
        }
    }
}
