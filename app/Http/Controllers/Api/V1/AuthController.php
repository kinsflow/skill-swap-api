<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Enums\UserStatus;
use App\Enums\VerificationLevel;
use App\Exceptions\VerificationException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\ResendVerificationRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Http\Requests\Auth\VerifyEmailRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\CreditEngine;
use App\Services\VerificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Tymon\JWTAuth\Facades\JWTAuth;

class AuthController extends Controller
{
    public function __construct(
        private readonly CreditEngine $creditEngine,
        private readonly VerificationService $verificationService
    ) {}

    public function register(RegisterRequest $request): JsonResponse
    {
        $user = User::create([
            'email' => $request->email,
            'username' => $request->username,
            'password' => Hash::make($request->password),
            'display_name' => $request->display_name,
            'timezone' => $request->timezone ?? 'UTC',
            'locale' => 'en',
            'status' => UserStatus::Pending,
            'verification_level' => VerificationLevel::Unverified,
        ]);

        // Create wallet with bonus credits
        $this->creditEngine->createWalletForUser($user);

        // Send verification email
        $verificationToken = $this->verificationService->createEmailVerification($user);

        // Generate JWT tokens for the new user
        $accessToken = JWTAuth::fromUser($user);
        JWTAuth::factory()->setTTL(10080); // 7 days
        $refreshToken = JWTAuth::claims(['type' => 'refresh'])->fromUser($user);

        return response()->json([
            'data' => [
                'id' => $user->id,
                'type' => 'user',
                'attributes' => [
                    'email' => $user->email,
                    'username' => $user->username,
                    'display_name' => $user->display_name,
                    'status' => $user->status->value,
                    'verification_level' => $user->verification_level->value,
                ],
            ],
            'meta' => [
                'message' => 'Account created. Please check your email to verify your account.',
                'access_token' => $accessToken,
                'refresh_token' => $refreshToken,
                'token_type' => 'Bearer',
                'expires_in' => config('jwt.ttl', 15) * 60,
                'verification' => [
                    'email_sent_to' => $user->email,
                    'expires_at' => $verificationToken->expires_at->toIso8601String(),
                    'resend_available_at' => now()->addMinutes(config('skillswap.verification.email.resend_cooldown_minutes', 2))->toIso8601String(),
                ],
                'next_steps' => [
                    'Check email for verification link',
                    'Click link to verify account',
                    'Complete profile after verification',
                ],
            ],
        ], 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $credentials = $request->only('email', 'password');
        $rememberMe = $request->boolean('remember_me');

        if (!$token = JWTAuth::attempt($credentials)) {
            return response()->json([
                'error' => [
                    'code' => 'AUTH_CREDENTIALS_INVALID',
                    'message' => 'Invalid email or password',
                ],
            ], 401);
        }

        $user = auth()->user();

        if (!$user->status->canLogin()) {
            JWTAuth::invalidate($token);
            return response()->json([
                'error' => [
                    'code' => 'ACCOUNT_SUSPENDED',
                    'message' => 'Account has been suspended',
                ],
            ], 403);
        }

        JWTAuth::factory()->setTTL($rememberMe ? 43200 : 10080); // 30 days or 7 days
        $refreshToken = JWTAuth::claims(['type' => 'refresh'])->fromUser($user);

        $response = [
            'data' => [
                'access_token' => $token,
                'refresh_token' => $refreshToken,
                'token_type' => 'Bearer',
                'expires_in' => config('jwt.ttl', 15) * 60,
            ],
            'meta' => [
                'user' => [
                    'id' => $user->id,
                    'email' => $user->email,
                    'username' => $user->username,
                    'status' => $user->status->value,
                    'verification_level' => $user->verification_level?->value ?? VerificationLevel::Unverified->value,
                    'email_verified' => $user->isEmailVerified(),
                    'phone_verified' => false,
                ],
            ],
        ];

        // Add verification info for unverified users
        if (!$user->isEmailVerified()) {
            $eligibility = $this->verificationService->checkResendEligibility($user->email);
            
            $response['meta']['verification_required'] = true;
            $response['meta']['verification_pending'] = [
                'email' => $user->email,
                'resend_available_at' => $eligibility['resend_available_at'] ?? now()->toIso8601String(),
            ];
            $response['meta']['restrictions'] = [
                'Cannot create skill offers',
                'Cannot create skill requests',
                'Cannot send match requests',
                'Cannot book sessions',
            ];
        }

        return response()->json($response);
    }

    public function refresh(Request $request): JsonResponse
    {
        try {
            $newToken = JWTAuth::parseToken()->refresh();
            $user = auth()->user();

            JWTAuth::factory()->setTTL(10080);
            $refreshToken = JWTAuth::claims(['type' => 'refresh'])->fromUser($user);

            return response()->json([
                'data' => [
                    'access_token' => $newToken,
                    'refresh_token' => $refreshToken,
                    'token_type' => 'Bearer',
                    'expires_in' => config('jwt.ttl', 15) * 60,
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => [
                    'code' => 'AUTH_TOKEN_INVALID',
                    'message' => 'Invalid or expired refresh token',
                ],
            ], 401);
        }
    }

    public function logout(): JsonResponse
    {
        JWTAuth::invalidate(JWTAuth::getToken());

        return response()->json(null, 204);
    }

    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        Password::sendResetLink($request->only('email'));

        return response()->json([
            'meta' => [
                'message' => 'If an account exists, a reset email has been sent',
            ],
        ]);
    }

    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill([
                    'password' => Hash::make($password),
                ])->save();
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            return response()->json([
                'error' => [
                    'code' => 'AUTH_TOKEN_INVALID',
                    'message' => 'Invalid or expired reset token',
                ],
            ], 400);
        }

        return response()->json([
            'meta' => [
                'message' => 'Password has been reset',
            ],
        ]);
    }

    public function verifyEmail(VerifyEmailRequest $request): JsonResponse
    {
        try {
            $user = $this->verificationService->verifyEmail($request->token, $request->email ?? null);

            // Generate new JWT tokens with updated claims
            $accessToken = JWTAuth::fromUser($user);
            JWTAuth::factory()->setTTL(10080);
            $refreshToken = JWTAuth::claims(['type' => 'refresh'])->fromUser($user);

            return response()->json([
                'data' => [
                    'id' => $user->id,
                    'type' => 'user',
                    'attributes' => [
                        'email' => $user->email,
                        'username' => $user->username,
                        'status' => $user->status->value,
                        'verification_level' => $user->verification_level->value,
                        'email_verified_at' => $user->email_verified_at->toIso8601String(),
                    ],
                ],
                'meta' => [
                    'message' => 'Email verified successfully',
                    'credits_awarded' => config('skillswap.credits.email_verification_bonus', 0.50),
                    'new_access_token' => $accessToken,
                    'new_refresh_token' => $refreshToken,
                ],
            ]);
        } catch (VerificationException $e) {
            return response()->json([
                'error' => [
                    'code' => $e->getErrorCode(),
                    'message' => $e->getMessage(),
                    'details' => $e->getDetails(),
                ],
            ], $e->getHttpStatus());
        }
    }

    public function resendVerification(ResendVerificationRequest $request): JsonResponse
    {
        try {
            $verificationToken = $this->verificationService->resendEmailVerification($request->email);
            $eligibility = $this->verificationService->checkResendEligibility($request->email);

            return response()->json([
                'data' => [
                    'verification_id' => $verificationToken->id,
                    'email' => $verificationToken->identifier,
                    'expires_at' => $verificationToken->expires_at->toIso8601String(),
                    'expires_in_seconds' => $verificationToken->expires_at->diffInSeconds(now()),
                ],
                'meta' => [
                    'message' => 'Verification email sent',
                    'resend_available_at' => now()->addMinutes(config('skillswap.verification.email.resend_cooldown_minutes', 2))->toIso8601String(),
                    'attempts_remaining_today' => $eligibility['attempts_remaining_today'] ?? 0,
                ],
            ]);
        } catch (VerificationException $e) {
            return response()->json([
                'error' => [
                    'code' => $e->getErrorCode(),
                    'message' => $e->getMessage(),
                    'details' => $e->getDetails(),
                ],
            ], $e->getHttpStatus());
        }
    }

    public function verificationStatus(Request $request): JsonResponse
    {
        $user = $request->user();
        $status = $this->verificationService->getVerificationStatus($user);

        return response()->json([
            'data' => $status,
        ]);
    }
}
