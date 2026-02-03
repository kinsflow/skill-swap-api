<?php

declare(strict_types=1);

namespace App\Enums;

enum NotificationType: string
{
    case MatchNew = 'match_new';
    case MatchAccepted = 'match_accepted';
    case MatchDeclined = 'match_declined';
    case SessionRequested = 'session_requested';
    case SessionConfirmed = 'session_confirmed';
    case SessionReminder = 'session_reminder';
    case SessionStarted = 'session_started';
    case SessionCompleted = 'session_completed';
    case SessionCancelled = 'session_cancelled';
    case ReviewReceived = 'review_received';
    case DisputeOpened = 'dispute_opened';
    case DisputeUpdate = 'dispute_update';
    case DisputeResolved = 'dispute_resolved';
    case CreditsReceived = 'credits_received';
    case CreditsDeducted = 'credits_deducted';
    case SystemAnnouncement = 'system_announcement';

    public function label(): string
    {
        return match ($this) {
            self::MatchNew => 'New match suggestion',
            self::MatchAccepted => 'Match was accepted',
            self::MatchDeclined => 'Match was declined',
            self::SessionRequested => 'Session request received',
            self::SessionConfirmed => 'Session was confirmed',
            self::SessionReminder => 'Upcoming session reminder',
            self::SessionStarted => 'Session has begun',
            self::SessionCompleted => 'Session finished',
            self::SessionCancelled => 'Session was cancelled',
            self::ReviewReceived => 'New review posted',
            self::DisputeOpened => 'Dispute filed',
            self::DisputeUpdate => 'Dispute status changed',
            self::DisputeResolved => 'Dispute concluded',
            self::CreditsReceived => 'Credits added to wallet',
            self::CreditsDeducted => 'Credits removed from wallet',
            self::SystemAnnouncement => 'Platform announcement',
        };
    }
}
