<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Resources\UserResource;
use App\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    protected AuthService $authService;

    public function __construct(AuthService $authService)
    {
        $this->authService = $authService;
    }

    /**
     * SSO Login Handler.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        try {
            $credentials = $request->validated();
            $ipAddress = $request->ip();
            $userAgent = $request->userAgent();

            $result = $this->authService->login(
                $credentials['email'],
                $credentials['password'],
                $credentials['app_code'] ?? null,
                $ipAddress,
                $userAgent
            );

            if (!$result) {
                return response()->json([
                    'status' => false,
                    'message' => 'Invalid email or password.'
                ], 401);
            }

            return response()->json([
                'status' => true,
                'message' => 'Login successful.',
                'token' => $result['token'],
                'user' => new UserResource($result['user']),
                'applications' => $result['applications']
            ]);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error("SSO LOGIN ERROR: " . $e->getMessage() . "\n" . $e->getTraceAsString());
            return response()->json([
                'status' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Fetch current user profile with active application permissions.
     */
    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        $user->load('applications');

        return response()->json([
            'status' => true,
            'user' => new UserResource($user)
        ]);
    }

    /**
     * Revoke SSO session and logout.
     */
    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();
        $token = $user->token() ? $user->token()->id : null;

        $this->authService->logout($user, $token, $request->ip());

        return response()->json([
            'status' => true,
            'message' => 'Logged out successfully.'
        ]);
    }
}
