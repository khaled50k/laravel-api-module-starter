<?php

declare(strict_types=1);

namespace Modules\Auth\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Password;
use Modules\Auth\Requests\ForgotPasswordRequest;
use Modules\Auth\Requests\ResetPasswordRequest;
use Modules\Auth\Services\AuthService;
use Modules\Core\Abstracts\BaseController;

class PasswordResetController extends BaseController
{
    public function __construct(
        protected AuthService $authService
    ) {}

    /**
     * Send password reset link.
     *
     * @unauthenticated
     */
    public function forgot(ForgotPasswordRequest $request): JsonResponse
    {
        // Log password reset request
        activity()
            ->withProperties([
                'email' => $request->email,
                'ip' => $request->ip(),
            ])
            ->log('Password reset requested');

        $status = $this->authService->sendPasswordResetLink($request->email);

        if ($status === Password::RESET_LINK_SENT) {
            return $this->success(
                null,
                'Password reset link sent to your email'
            );
        }

        return $this->error(
            'Unable to send password reset link',
            400,
            ['email' => [__($status)]],
            'PASSWORD_RESET_FAILED'
        );
    }

    /**
     * Reset user password.
     *
     * @unauthenticated
     */
    public function reset(ResetPasswordRequest $request): JsonResponse
    {
        $status = $this->authService->resetPassword($request->validated());

        if ($status === Password::PASSWORD_RESET) {
            // Log password reset
            activity()
                ->withProperties(['ip' => $request->ip()])
                ->log('Password reset successfully');

            return $this->success(
                null,
                'Password has been reset successfully'
            );
        }

        return $this->error(
            'Unable to reset password',
            400,
            ['email' => [__($status)]],
            'PASSWORD_RESET_FAILED'
        );
    }
}
