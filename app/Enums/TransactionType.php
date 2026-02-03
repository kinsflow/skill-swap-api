<?php

declare(strict_types=1);

namespace App\Enums;

enum TransactionType: string
{
    case CreditPurchase = 'credit_purchase';
    case CreditBonus = 'credit_bonus';
    case SessionEarned = 'session_earned';
    case SessionSpent = 'session_spent';
    case EscrowHold = 'escrow_hold';
    case EscrowRelease = 'escrow_release';
    case EscrowRefund = 'escrow_refund';
    case DisputeAdjustment = 'dispute_adjustment';
    case Withdrawal = 'withdrawal';
    case AdminAdjustment = 'admin_adjustment';

    public function label(): string
    {
        return match ($this) {
            self::CreditPurchase => 'Bought credits with money',
            self::CreditBonus => 'Promotional/referral credits',
            self::SessionEarned => 'Credits received for teaching',
            self::SessionSpent => 'Credits paid for learning',
            self::EscrowHold => 'Credits moved to escrow',
            self::EscrowRelease => 'Credits released from escrow',
            self::EscrowRefund => 'Escrow returned to payer',
            self::DisputeAdjustment => 'Manual adjustment from dispute',
            self::Withdrawal => 'Credits converted to money',
            self::AdminAdjustment => 'Administrative modification',
        };
    }

    public function isDebit(): bool
    {
        return match ($this) {
            self::SessionSpent, self::EscrowHold, self::Withdrawal => true,
            default => false,
        };
    }
}
