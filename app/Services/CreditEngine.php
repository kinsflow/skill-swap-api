<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\TransactionType;
use App\Models\Session;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Support\Facades\DB;

/**
 * CreditEngine Service
 * 
 * Handles all credit-related calculations and wallet operations.
 * Implements time-weighted credit calculations and maintains immutable transaction ledger.
 */
class CreditEngine
{
    private const NEW_USER_BONUS = 2.00;
    private const EMAIL_VERIFICATION_BONUS = 0.50;
    private const PLATFORM_FEE_PERCENTAGE = 10;
    private const MINIMUM_TRANSACTION = 0.25;

    /**
     * Time multipliers for session duration discounts
     */
    private const TIME_MULTIPLIERS = [
        ['min' => 15, 'max' => 30, 'multiplier' => 1.00],
        ['min' => 31, 'max' => 60, 'multiplier' => 0.95],
        ['min' => 61, 'max' => 120, 'multiplier' => 0.90],
        ['min' => 121, 'max' => 240, 'multiplier' => 0.85],
        ['min' => 241, 'max' => PHP_INT_MAX, 'multiplier' => 0.80],
    ];

    /**
     * Calculate credits for a session based on duration and hourly rate.
     * Applies time-weighted multipliers for longer sessions.
     */
    public function calculateSessionCredits(int $durationMinutes, float $hourlyRate): array
    {
        $timeMultiplier = $this->getTimeMultiplier($durationMinutes);
        $baseCredits = ($durationMinutes / 60) * $hourlyRate;
        $totalCredits = round($baseCredits * $timeMultiplier, 2);

        return [
            'base_credits' => round($baseCredits, 2),
            'time_multiplier' => $timeMultiplier,
            'total_credits' => max($totalCredits, self::MINIMUM_TRANSACTION),
            'duration_minutes' => $durationMinutes,
            'hourly_rate' => $hourlyRate,
        ];
    }

    /**
     * Get time multiplier based on session duration.
     */
    public function getTimeMultiplier(int $durationMinutes): float
    {
        foreach (self::TIME_MULTIPLIERS as $range) {
            if ($durationMinutes >= $range['min'] && $durationMinutes <= $range['max']) {
                return $range['multiplier'];
            }
        }
        return 1.00;
    }

    /**
     * Calculate platform fee for teacher earnings.
     */
    public function calculatePlatformFee(float $amount): array
    {
        $feePercentage = config('skillswap.platform_fee_percentage', self::PLATFORM_FEE_PERCENTAGE);
        $fee = round($amount * ($feePercentage / 100), 2);
        $netAmount = round($amount - $fee, 2);

        return [
            'gross_amount' => $amount,
            'platform_fee' => $fee,
            'net_amount' => $netAmount,
            'fee_percentage' => $feePercentage,
        ];
    }

    /**
     * Create a wallet for a new user with bonus credits.
     */
    public function createWalletForUser(User $user): Wallet
    {
        return DB::transaction(function () use ($user) {
            $wallet = Wallet::create([
                'user_id' => $user->id,
                'available_balance' => self::NEW_USER_BONUS,
                'escrowed_balance' => 0,
                'lifetime_earned' => self::NEW_USER_BONUS,
                'lifetime_spent' => 0,
            ]);

            $this->recordTransaction(
                wallet: $wallet,
                type: TransactionType::CreditBonus,
                amount: self::NEW_USER_BONUS,
                description: 'Welcome bonus credits',
                metadata: ['reason' => 'new_account']
            );

            return $wallet;
        });
    }

    /**
     * Award email verification bonus.
     */
    public function awardEmailVerificationBonus(Wallet $wallet): Transaction
    {
        return DB::transaction(function () use ($wallet) {
            $wallet->lockForUpdate();
            $wallet->available_balance += self::EMAIL_VERIFICATION_BONUS;
            $wallet->lifetime_earned += self::EMAIL_VERIFICATION_BONUS;
            $wallet->version++;
            $wallet->save();

            return $this->recordTransaction(
                wallet: $wallet,
                type: TransactionType::CreditBonus,
                amount: self::EMAIL_VERIFICATION_BONUS,
                description: 'Email verification bonus',
                metadata: ['reason' => 'email_verified']
            );
        });
    }

    /**
     * Debit credits from a wallet.
     */
    public function debit(
        Wallet $wallet,
        float $amount,
        TransactionType $type,
        string $description,
        ?string $referenceType = null,
        ?string $referenceId = null,
        array $metadata = []
    ): Transaction {
        return DB::transaction(function () use ($wallet, $amount, $type, $description, $referenceType, $referenceId, $metadata) {
            $wallet->lockForUpdate();

            if (!$wallet->hasAvailableBalance($amount)) {
                throw new \DomainException('Insufficient credits available');
            }

            $wallet->available_balance -= $amount;
            $wallet->lifetime_spent += $amount;
            $wallet->version++;
            $wallet->save();

            return $this->recordTransaction(
                wallet: $wallet,
                type: $type,
                amount: -$amount,
                description: $description,
                referenceType: $referenceType,
                referenceId: $referenceId,
                metadata: $metadata
            );
        });
    }

    /**
     * Credit amount to a wallet.
     */
    public function credit(
        Wallet $wallet,
        float $amount,
        TransactionType $type,
        string $description,
        ?string $referenceType = null,
        ?string $referenceId = null,
        array $metadata = []
    ): Transaction {
        return DB::transaction(function () use ($wallet, $amount, $type, $description, $referenceType, $referenceId, $metadata) {
            $wallet->lockForUpdate();

            $wallet->available_balance += $amount;
            $wallet->lifetime_earned += $amount;
            $wallet->version++;
            $wallet->save();

            return $this->recordTransaction(
                wallet: $wallet,
                type: $type,
                amount: $amount,
                description: $description,
                referenceType: $referenceType,
                referenceId: $referenceId,
                metadata: $metadata
            );
        });
    }

    /**
     * Move credits to escrow.
     */
    public function holdInEscrow(Wallet $wallet, float $amount): void
    {
        DB::transaction(function () use ($wallet, $amount) {
            $wallet->lockForUpdate();

            if (!$wallet->hasAvailableBalance($amount)) {
                throw new \DomainException('Insufficient credits for escrow hold');
            }

            $wallet->available_balance -= $amount;
            $wallet->escrowed_balance += $amount;
            $wallet->version++;
            $wallet->save();
        });
    }

    /**
     * Release credits from escrow back to available.
     */
    public function releaseFromEscrow(Wallet $wallet, float $amount): void
    {
        DB::transaction(function () use ($wallet, $amount) {
            $wallet->lockForUpdate();

            if ((float) $wallet->escrowed_balance < $amount) {
                throw new \DomainException('Insufficient escrowed credits');
            }

            $wallet->escrowed_balance -= $amount;
            $wallet->available_balance += $amount;
            $wallet->version++;
            $wallet->save();
        });
    }

    /**
     * Remove credits from escrow (for transfer to payee).
     */
    public function removeFromEscrow(Wallet $wallet, float $amount): void
    {
        DB::transaction(function () use ($wallet, $amount) {
            $wallet->lockForUpdate();

            if ((float) $wallet->escrowed_balance < $amount) {
                throw new \DomainException('Insufficient escrowed credits');
            }

            $wallet->escrowed_balance -= $amount;
            $wallet->lifetime_spent += $amount;
            $wallet->version++;
            $wallet->save();
        });
    }

    /**
     * Record an immutable transaction.
     */
    private function recordTransaction(
        Wallet $wallet,
        TransactionType $type,
        float $amount,
        string $description,
        ?string $referenceType = null,
        ?string $referenceId = null,
        array $metadata = []
    ): Transaction {
        return Transaction::create([
            'wallet_id' => $wallet->id,
            'type' => $type,
            'amount' => $amount,
            'balance_after' => $wallet->available_balance,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'description' => $description,
            'metadata' => $metadata,
        ]);
    }

    /**
     * Calculate cancellation refund based on time before session.
     */
    public function calculateCancellationRefund(Session $session, User $cancelledBy): array
    {
        $hoursBeforeSession = now()->diffInHours($session->scheduled_start, false);
        $isCancelledByLearner = $cancelledBy->id === $session->learner_id;
        $isCancelledByTeacher = $cancelledBy->id === $session->teacher_id;

        if ($isCancelledByTeacher) {
            return [
                'refund_percentage' => 100,
                'refund_amount' => (float) $session->total_credits,
                'reason' => 'Cancelled by teacher',
            ];
        }

        $refundPercentage = match (true) {
            $hoursBeforeSession > 48 => 100,
            $hoursBeforeSession >= 24 => 75,
            $hoursBeforeSession >= 12 => 50,
            $hoursBeforeSession > 0 => 25,
            default => 0, // No-show
        };

        $refundAmount = round((float) $session->total_credits * ($refundPercentage / 100), 2);

        return [
            'refund_percentage' => $refundPercentage,
            'refund_amount' => $refundAmount,
            'reason' => $this->getRefundReason($hoursBeforeSession),
        ];
    }

    private function getRefundReason(int $hoursBeforeSession): string
    {
        return match (true) {
            $hoursBeforeSession > 48 => 'Cancelled more than 48 hours before session',
            $hoursBeforeSession >= 24 => 'Cancelled 24-48 hours before session',
            $hoursBeforeSession >= 12 => 'Cancelled 12-24 hours before session',
            $hoursBeforeSession > 0 => 'Cancelled less than 12 hours before session',
            default => 'No-show',
        };
    }
}
