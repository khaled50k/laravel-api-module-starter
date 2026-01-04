<?php

declare(strict_types=1);

namespace Modules\Auth\Controllers;

use Illuminate\Http\JsonResponse;
use Modules\Auth\Requests\RegisterRequest;
use Modules\Auth\Resources\AuthResource;
use Modules\Auth\Services\AuthService;
use Modules\Core\Abstracts\BaseController;

class RegisterController extends BaseController
{
    public function __construct(
        protected AuthService $authService
    ) {}

    /**
     * Handle user registration.
     *
     * @unauthenticated
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        $result = $this->authService->register($request->validated());

        // Log registration
        activity()
            ->performedOn($result['user'])
            ->causedBy($result['user'])
            ->withProperties([
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ])
            ->log('User registered');

        return $this->created(
            new AuthResource($result),
            'Registration successful'
        );
    }
}
