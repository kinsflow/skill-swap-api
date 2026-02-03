<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\EscrowStatus;
use App\Enums\SessionStatus;
use App\Enums\TransactionType;
use App\Models\Escrow;
use App\Models\Session;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * EscrowService
 * 
 * Handles all escrow operations with transactional integrity.
 * Ensures atomic operations for credit holds, releases, and refunds.
 */
class EscrowService
{
    private const ESCROW_EXPIRY_HOURS = 48;
    private const REVIEW_WINDOW_HOURS = 24;

    public function __construct(
        private readonly CreditEngine $creditEngine
    ) {}

    /**
     * Create a pending escrow for a session request.
     * Credits are validated but not yet held.
     */
    public function createPendingEscrow(Session $session): Escrow
    {
        return DB::transaction(function () use ($session) {
            $learnerWallet = $session->learner->wallet;
            $teacherWallet = $session->teacher->wallet;

            // Validate learner has sufficient credits
            if (!$learnerWallet->hasAvailableBalance((float) $session->total_credits)) {
                throw new \DomainException('Insufficient credits to book session');
            }

            return Escrow::create([
                'session_id' => $session->id,
                'payer_wallet_id' => $learnerWallet->id,
                'payee_wallet_id' => $teacherWallet->id,
                'amount' => $session->total_credits,
                'status' => EscrowStatus::Pending,
                'expires_at' => $session->scheduled_end->addHours(self::ESCROW_EXPIRY_HOURS),
            ]);
        });
    }

    /**
     * Hold credits in escrow when session is confirmed.
     * This is a transactional operation that moves credits from available to escrowed.
     */
    public function holdCredits(Escrow $escrow): Escrow
    {
        return DB::transaction(function () use ($escrow) {
            $escrow->lockForUpdate();

            if ($escrow->status !== EscrowStatus::Pending) {
                throw new \DomainException('Escrow is not in pending state');
            }

            $payerWallet = $escrow->payerWallet;

            // Move credits to escrow
            $this->creditEngine->holdInEscrow($payerWallet, (float) $escrow->amount);

            // Record the escrow hold transaction
            $this->creditEngine->debit(
                wallet: $payerWallet,
                amount: 0, // Already moved via holdInEscrow
                type: TransactionType::EscrowHold,
                description: 'Credits held in escrow for session',
                referenceType: Session::class,
                referenceId: $escrow->session_id,
                metadata: ['escrow_id' => $escrow->id]
            );

            $escrow->status = EscrowStatus::Held;
            $escrow->held_at = now();
            $escrow->save();

            return $escrow;
        });
    }

    /**
     * Release escrow credits to the teacher after session completion.
     * Applies platform fee before transfer.
     */
    public function releaseCredits(Escrow $escrow): Escrow
    {
        return DB::transaction(function () use ($escrow) {
            $escrow->lockForUpdate();

            if (!$escrow->status->isActive()) {
                throw new \DomainException('Escrow is not in an active state');
            }

            $payerWallet = $escrow->payerWallet;
            $payeeWallet = $escrow->payeeWallet;
            $session = $escrow->session;

            // Calculate amounts with platform fee
            $feeCalculation = $this->creditEngine->calculatePlatformFee((float) $escrow->amount);

            // Remove from payer's escrowed balance
            $this->creditEngine->removeFromEscrow($payerWallet, (float) $escrow->amount);

            // Record debit transaction for learner
            $this->creditEngine->debit(
                wallet: $payerWallet,
                amount: 0, // Already removed via removeFromEscrow
                type: TransactionType::SessionSpent,
                description: "Session payment to @{$session->teacher->username}",
                referenceType: Session::class,
                referenceId: $session->id,
                metadata: $feeCalculation
            );

            // Credit teacher (minus platform fee)
            $this->creditEngine->credit(
                wallet: $payeeWallet,
                amount: $feeCalculation['net_amount'],
                type: TransactionType::SessionEarned,
                description: "Earned from session with @{$session->learner->username}",
                referenceType: Session::class,
                referenceId: $session->id,
                metadata: $feeCalculation
            );

            $escrow->status = EscrowStatus::Released;
            $escrow->released_at = now();
            $escrow->released_amount = $feeCalculation['net_amount'];
            $escrow->save();

            // Update teacher session count
            $session->teacher->increment('total_sessions_taught');
            $session->learner->increment('total_sessions_learned');

            return $escrow;
        });
    }

    /**
     * Refund escrow credits to the learner.
     */
    public function refundCredits(Escrow $escrow, float $refundPercentage = 100): Escrow
    {
        return DB::transaction(function () use ($escrow, $refundPercentage) {
            $escrow->lockForUpdate();

            if (!$escrow->status->isActive()) {
                throw new \DomainException('Escrow is not in an active state');
            }

            $payerWallet = $escrow->payerWallet;
            $refundAmount = round((float) $escrow->amount * ($refundPercentage / 100), 2);

            // Release from escrow back to available
            $this->creditEngine->releaseFromEscrow($payerWallet, (float) $escrow->amount);

            // Record refund transaction
            $this->creditEngine->credit(
                wallet: $payerWallet,
                amount: 0, // Already added via releaseFromEscrow
                type: TransactionType::EscrowRefund,
                description: 'Session cancellation refund',
                referenceType: Session::class,
                referenceId: $escrow->session_id,
                metadata: [
                    'refund_percentage' => $refundPercentage,
                    'refund_amount' => $refundAmount,
                    'original_amount' => $escrow->amount,
                ]
            );

            $escrow->status = $refundPercentage === 100 
                ? EscrowStatus::Refunded 
                : EscrowStatus::Partial;
            $escrow->released_at = now();
            $escrow->released_amount = $refundAmount;
            $escrow->save();

            return $escrow;
        });
    }

    /**
     * Handle partial release for dispute resolution.
     */
    public function resolveDispute(Escrow $escrow, float $learnerPercentage): Escrow
    {
        return DB::transaction(function () use ($escrow, $learnerPercentage) {
            $escrow->lockForUpdate();

            if ($escrow->status !== EscrowStatus::Held) {
                throw new \DomainException('Escrow must be held to resolve dispute');
            }

            $payerWallet = $escrow->payerWallet;
            $payeeWallet = $escrow->payeeWallet;
            $session = $escrow->session;

            $learnerAmount = round((float) $escrow->amount * ($learnerPercentage / 100), 2);
            $teacherAmount = (float) $escrow->amount - $learnerAmount;

            // Remove from escrow
            $this->creditEngine->removeFromEscrow($payerWallet, (float) $escrow->amount);

            // Refund learner portion
            if ($learnerAmount > 0) {
                $this->creditEngine->credit(
                    wallet: $payerWallet,
                    amount: $learnerAmount,
                    type: TransactionType::DisputeAdjustment,
                    description: 'Dispute resolution refund',
                    referenceType: Session::class,
                    referenceId: $session->id,
                    metadata: ['dispute_id' => $escrow->dispute_id]
                );
            }

            // Credit teacher portion (no platform fee on disputes)
            if ($teacherAmount > 0) {
                $this->creditEngine->credit(
                    wallet: $payeeWallet,
                    amount: $teacherAmount,
                    type: TransactionType::DisputeAdjustment,
                    description: 'Dispute resolution payment',
                    referenceType: Session::class,
                    referenceId: $session->id,
                    metadata: ['dispute_id' => $escrow->dispute_id]
                );
            }

            $escrow->status = EscrowStatus::Partial;
            $escrow->released_at = now();
            $escrow->released_amount = $teacherAmount;
            $escrow->save();

            return $escrow;
        });
    }

    /**
     * Auto-release expired escrows.
     */
    public function processExpiredEscrows(): int
    {
        $expiredEscrows = Escrow::where('status', EscrowStatus::Held)
            ->where('expires_at', '<=', now())
            ->whereDoesntHave('dispute', function ($query) {
                $query->whereNotIn('status', ['resolved', 'closed']);
            })
            ->get();

        $processed = 0;

        foreach ($expiredEscrows as $escrow) {
            try {
                $this->releaseCredits($escrow);
                $escrow->update(['status' => EscrowStatus::Expired]);
                $processed++;
            } catch (\Exception $e) {
                report($e);
            }
        }

        return $processed;
    }

    /**
     * Get escrow expiration time.
     */
    public function getExpirationTime(Session $session): \DateTimeInterface
    {
        return $session->scheduled_end->addHours(self::ESCROW_EXPIRY_HOURS);
    }
}
