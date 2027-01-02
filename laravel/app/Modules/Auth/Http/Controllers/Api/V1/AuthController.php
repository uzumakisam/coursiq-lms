<?php

declare(strict_types=1);

namespace App\Modules\Auth\Http\Controllers\Api\V1;

use App\Modules\Auth\Application\Actions\LoginUserAction;
use App\Modules\Auth\Application\Actions\LogoutUserAction;
use App\Modules\Auth\Application\Actions\RegisterUserAction;
use App\Modules\Auth\Http\Requests\ForgotPasswordRequest;
use App\Modules\Auth\Http\Requests\LoginRequest;
use App\Modules\Auth\Http\Requests\RegisterRequest;
use App\Modules\Auth\Http\Requests\ResetPasswordRequest;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;

class AuthController
{
    public function __construct(
        private readonly RegisterUserAction $registerUserAction,
        private readonly LoginUserAction $loginUserAction,
        private readonly LogoutUserAction $logoutUserAction,
    ) {
    }

    public function register(RegisterRequest $request): JsonResponse
    {
        $user = $this->registerUserAction->execute($request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Registration successful. Verify your email.',
            'data' => [
                'user_id' => $user->id,
                'email_verification_required' => true,
            ],
        ], 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        try {
            $result = $this->loginUserAction->execute($request->validated(), (string) $request->ip());

            if (!$result['token']) {
                return response()->json(['success' => true, 'data' => ['requires_2fa' => true]], 202);
            }

            return response()->json([
                'success' => true,
                'message' => 'Login successful',
                'data' => [
                    'access_token' => $result['token'],
                    'token_type' => 'Bearer',
                    'expires_in' => 3600,
                    'requires_2fa' => false,
                    'user' => [
                        'id' => $result['user']->id,
                        'email' => $result['user']->email,
                        'roles' => $result['user']->roles()->pluck('slug')->values(),
                    ],
                ],
            ]);
        } catch (AuthenticationException $exception) {
            $status = $exception->getMessage() === 'Account suspended.' ? 423 : 401;

            return response()->json([
                'success' => false,
                'message' => $exception->getMessage(),
            ], $status);
        }
    }

    public function logout(Request $request): JsonResponse
    {
        $this->logoutUserAction->execute($request->user());

        return response()->json([
            'success' => true,
            'message' => 'Logout successful',
        ]);
    }

    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        Password::sendResetLink($request->validated());

        return response()->json([
            'success' => true,
            'message' => 'If your account exists, a password reset link has been sent.',
        ]);
    }

    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        $status = Password::reset($request->validated(), function ($user, string $password): void {
            $user->password = $password;
            $user->save();
        });

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages([
                'email' => [__($status)],
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Password reset successful',
        ]);
    }
}
