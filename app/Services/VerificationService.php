<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\TokenStatus;
use App\Enums\UserStatus;
use App\Enums\VerificationEvent;
use App\Enums\VerificationLevel;
use App\Enums\VerificationType;
use App\Exceptions\VerificationException;
use App\Mail\VerifyEmailMail;
use App\Models\User;
use App\Models\VerificationLog;
use App\Models\VerificationToken;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * VerificationService
 * 
 * Handles email and phone verification lifecycle including token generation,
 * verification, and resend logic with proper rate limiting.
 */
class VerificationService
{
    public function __construct(
        private readonly CreditEngine $creditEngine
    ) {}

    /**
     * Create email verification token and send verification email.
     */
    public function createEmailVerification(User $user): VerificationToken
    {
        return DB::transaction(function () use ($user) {
            // Invalidate any existing pending tokens
            $this->invalidateExistingTokens($user, VerificationType::Email);

            // Generate secure token (64 chars, URL-safe base64)
            $token = $this->generateSecureToken();
            $tokenHash = hash('sha256', $token);

            // Create token record
            $verificationToken = VerificationToken::create([
                'user_id' => $user->id,
                'type' => VerificationType::Email,
                'token_hash' => $tokenHash,
                'identifier' => $user->email,
                'status' => TokenStatus::Pending,
                'attempts' => 0,
                'max_attempts' => config('skillswap.verification.email.max_attempts', 5),
                'expires_at' => now()->addHours(config('skillswap.verification.email.expiry_hours', 1)),
                'ip_address' => request()->ip(),
                'user_agent' => substr(request()->userAgent() ?? '', 0, 500),
                'created_at' => now(),
            ]);

            // Log token creation
            $this->logEvent($user, VerificationEvent::TokenCreated, VerificationType::Email, $user->email, true, $verificationToken);

            // Send email immediately (pass raw token, NOT hash)
            Mail::to($user)->send(new VerifyEmailMail($user, $token, $verificationToken->expires_at));

            // Log email sent
            $this->logEvent($user, VerificationEvent::TokenSent, VerificationType::Email, $user->email, true, $verificationToken);

            return $verificationToken;
        });
    }

    /**
     * Verify email with token.
     * 
     * @throws VerificationException
     */
    public function verifyEmail(string $token, ?string $email = null): User
    {
        return DB::transaction(function () use ($token, $email) {
            $tokenHash = hash('sha256', $token);

            // Build query - email is optional for lookup
            $query = VerificationToken::where('token_hash', $tokenHash)
                ->where('type', VerificationType::Email);

            // If email is provided, use it for additional verification
            if ($email !== null) {
                $query->where('identifier', $email);
            }

            $verificationToken = $query->first();

            if (!$verificationToken) {
                throw new VerificationException('VERIFICATION_TOKEN_NOT_FOUND', 'Invalid verification token');
            }

            $user = $verificationToken->user;
            $identifier = $verificationToken->identifier;

            // Check if already verified
            if ($user->isEmailVerified()) {
                throw new VerificationException('VERIFICATION_ALREADY_VERIFIED', 'Email is already verified');
            }

            // Increment attempts
            $verificationToken->incrementAttempts();

            // Check token status
            if ($verificationToken->status !== TokenStatus::Pending) {
                $this->logEvent($user, VerificationEvent::AttemptFailed, VerificationType::Email, $identifier, false, $verificationToken, 'token_not_pending');
                throw new VerificationException('VERIFICATION_TOKEN_INVALID', 'Token is no longer valid');
            }

            // Check expiration
            if ($verificationToken->isExpired()) {
                $verificationToken->markAsExpired();
                $this->logEvent($user, VerificationEvent::TokenExpired, VerificationType::Email, $identifier, false, $verificationToken);
                throw new VerificationException('VERIFICATION_TOKEN_EXPIRED', 'Verification token has expired');
            }

            // Check exhausted
            if ($verificationToken->isExhausted()) {
                $this->logEvent($user, VerificationEvent::TokenExhausted, VerificationType::Email, $identifier, false, $verificationToken);
                throw new VerificationException('VERIFICATION_TOKEN_EXHAUSTED', 'Maximum verification attempts exceeded');
            }

            // Success - mark token as verified
            $verificationToken->markAsVerified();

            // Update user
            $user->update([
                'email_verified_at' => now(),
                'status' => UserStatus::Active,
                'verification_level' => VerificationLevel::EmailVerified,
            ]);

            // Award verification bonus credits
            if ($user->wallet) {
                $this->creditEngine->awardEmailVerificationBonus($user->wallet);
            }

            // Log success
            $this->logEvent($user, VerificationEvent::AttemptSuccess, VerificationType::Email, $identifier, true, $verificationToken);
            $this->logEvent($user, VerificationEvent::LevelUpgraded, VerificationType::Email, $identifier, true, $verificationToken, null, [
                'new_level' => VerificationLevel::EmailVerified->value,
            ]);

            return $user->fresh();
        });
    }

    /**
     * Resend verification email.
     * 
     * @throws VerificationException
     */
    public function resendEmailVerification(string $email): VerificationToken
    {
        $user = User::where('email', $email)->first();

        if (!$user) {
            // Don't reveal if email exists - return generic response
            throw new VerificationException('VERIFICATION_ALREADY_VERIFIED', 'If this email exists and is unverified, a verification email will be sent');
        }

        // Check if already verified
        if ($user->isEmailVerified()) {
            throw new VerificationException('VERIFICATION_ALREADY_VERIFIED', 'Email is already verified');
        }

        // Check cooldown
        $eligibility = $this->checkResendEligibility($email);
        
        if (!$eligibility['can_resend']) {
            if ($eligibility['reason'] === 'cooldown') {
                throw new VerificationException(
                    'VERIFICATION_RESEND_COOLDOWN',
                    'Please wait before requesting another verification email',
                    ['resend_available_at' => $eligibility['resend_available_at']]
                );
            }
            
            if ($eligibility['reason'] === 'daily_limit') {
                throw new VerificationException(
                    'VERIFICATION_DAILY_LIMIT',
                    'Daily verification email limit reached'
                );
            }
        }

        // Create new verification
        $verificationToken = $this->createEmailVerification($user);

        // Log resend
        $this->logEvent($user, VerificationEvent::TokenResent, VerificationType::Email, $email, true, $verificationToken);

        return $verificationToken;
    }

    /**
     * Check if user can resend verification email.
     */
    public function checkResendEligibility(string $email): array
    {
        $cooldownMinutes = config('skillswap.verification.email.resend_cooldown_minutes', 2);
        $dailyLimit = config('skillswap.verification.email.daily_limit', 5);

        // Get last token for this email
        $lastToken = VerificationToken::where('identifier', $email)
            ->where('type', VerificationType::Email)
            ->orderByDesc('created_at')
            ->first();

        // Check cooldown
        if ($lastToken && $lastToken->created_at->addMinutes($cooldownMinutes)->isFuture()) {
            return [
                'can_resend' => false,
                'reason' => 'cooldown',
                'resend_available_at' => $lastToken->created_at->addMinutes($cooldownMinutes)->toIso8601String(),
                'seconds_remaining' => $lastToken->created_at->addMinutes($cooldownMinutes)->diffInSeconds(now()),
            ];
        }

        // Check daily limit
        $todayCount = VerificationToken::where('identifier', $email)
            ->where('type', VerificationType::Email)
            ->where('created_at', '>=', now()->startOfDay())
            ->count();

        if ($todayCount >= $dailyLimit) {
            return [
                'can_resend' => false,
                'reason' => 'daily_limit',
                'attempts_today' => $todayCount,
                'daily_limit' => $dailyLimit,
            ];
        }

        return [
            'can_resend' => true,
            'attempts_remaining_today' => $dailyLimit - $todayCount,
            'resend_available_at' => now()->toIso8601String(),
        ];
    }

    /**
     * Get verification status for a user.
     */
    public function getVerificationStatus(User $user): array
    {
        $emailStatus = [
            'verified' => $user->isEmailVerified(),
            'verified_at' => $user->email_verified_at?->toIso8601String(),
            'email' => $user->email,
        ];

        if (!$user->isEmailVerified()) {
            $eligibility = $this->checkResendEligibility($user->email);
            $emailStatus['can_resend'] = $eligibility['can_resend'];
            $emailStatus['resend_available_at'] = $eligibility['resend_available_at'] ?? null;
            $emailStatus['attempts_remaining_today'] = $eligibility['attempts_remaining_today'] ?? 0;
        }

        return [
            'email' => $emailStatus,
            'verification_level' => $user->verification_level->value,
            'can_trade' => $user->verification_level->canTrade(),
        ];
    }

    /**
     * Invalidate all existing pending tokens for a user and type.
     */
    private function invalidateExistingTokens(User $user, VerificationType $type): void
    {
        VerificationToken::where('user_id', $user->id)
            ->where('type', $type)
            ->where('status', TokenStatus::Pending)
            ->each(function (VerificationToken $token) use ($user, $type) {
                $token->markAsInvalidated();
                $this->logEvent($user, VerificationEvent::TokenInvalidated, $type, $token->identifier, true, $token);
            });
    }

    /**
     * Generate a secure random token.
     */
    private function generateSecureToken(): string
    {
        // 32 bytes = 64 hex chars, URL-safe base64
        return bin2hex(random_bytes(32));
    }

    /**
     * Log a verification event.
     */
    private function logEvent(
        User $user,
        VerificationEvent $event,
        VerificationType $type,
        string $identifier,
        bool $success,
        ?VerificationToken $token = null,
        ?string $failureReason = null,
        ?array $metadata = null
    ): void {
        VerificationLog::record($user, $event, $type, $identifier, $success, $token, $failureReason, $metadata);
    }
}
