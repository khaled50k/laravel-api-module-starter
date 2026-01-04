<?php

declare(strict_types=1);

namespace Modules\Auth\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Auth\Requests\LoginRequest;
use Modules\Auth\Resources\AuthResource;
use Modules\Auth\Services\AuthService;
use Modules\Core\Abstracts\BaseController;
use Modules\User\Resources\UserResource;

class LoginController extends BaseController
{
    public function __construct(
        protected AuthService $authService
    ) {}

    /**
     * Handle user login.
     *
     * @unauthenticated
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $result = $this->authService->login($request->validated());

        if (! $result) {
            // Log failed attempt
            activity()
                ->withProperties([
                    'email' => $request->email,
                    'ip' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                ])
                ->log('Failed login attempt');

            return $this->error(
                'Invalid credentials',
                401,
                [],
                'INVALID_CREDENTIALS'
            );
        }

        // Log successful login
        activity()
            ->performedOn($result['user'])
            ->causedBy($result['user'])
            ->withProperties([
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ])
            ->log('User logged in');

        return $this->success(
            new AuthResource($result),
            'Login successful'
        );
    }

    /**
     * Handle user logout.
     */
    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();

        // Log logout
        activity()
            ->performedOn($user)
            ->causedBy($user)
            ->log('User logged out');

        $this->authService->logout($user);

        return $this->success(null, 'Logged out successfully');
    }

    /**
     * Logout from all devices.
     */
    public function logoutAll(Request $request): JsonResponse
    {
        $user = $request->user();

        // Log logout all
        activity()
            ->performedOn($user)
            ->causedBy($user)
            ->log('User logged out from all devices');

        $this->authService->logoutAll($user);

        return $this->success(null, 'Logged out from all devices');
    }

    /**
     * Refresh the current token.
     */
    public function refresh(Request $request): JsonResponse
    {
        $result = $this->authService->refreshToken(
            $request->user(),
            $request->input('device_name')
        );

        return $this->success([
            'token' => $result['token'],
            'expires_at' => $result['expires_at'],
        ], 'Token refreshed successfully');
    }

    /**
     * Get the authenticated user.
     */
    public function me(Request $request): JsonResponse
    {
        return $this->success(
            new UserResource($request->user()->load('roles', 'permissions')),
            'User retrieved successfully'
        );
    }
}
