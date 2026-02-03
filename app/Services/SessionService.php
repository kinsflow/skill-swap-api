<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\MatchStatus;
use App\Enums\SessionStatus;
use App\Models\SkillMatch;
use App\Models\Session;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * SessionService
 * 
 * Handles session lifecycle management including creation, 
 * confirmation, completion, and cancellation.
 */
class SessionService
{
    public function __construct(
        private readonly CreditEngine $creditEngine,
        private readonly EscrowService $escrowService
    ) {}

    /**
     * Create a new session from an accepted match.
     */
    public function createFromMatch(
        SkillMatch $match,
        User $requester,
        \DateTimeInterface $scheduledStart,
        int $durationMinutes,
        ?string $notes = null
    ): Session {
        return DB::transaction(function () use ($match, $requester, $scheduledStart, $durationMinutes, $notes) {
            if ($match->status !== MatchStatus::Accepted) {
                throw new \DomainException('Match must be accepted before creating a session');
            }

            // Get provider's skill to determine hourly rate
            $providerSkill = $match->provider->skillOffers()
                ->where('skill_id', $match->skill_id)
                ->first();

            if (!$providerSkill) {
                throw new \DomainException('Provider no longer offers this skill');
            }

            $hourlyRate = (float) $providerSkill->hourly_rate;
            $creditCalculation = $this->creditEngine->calculateSessionCredits($durationMinutes, $hourlyRate);

            // Validate learner has sufficient credits
            $learner = $match->requester;
            if (!$learner->wallet->hasAvailableBalance($creditCalculation['total_credits'])) {
                throw new \DomainException('Insufficient credits to book this session');
            }

            $scheduledEnd = (clone $scheduledStart)->modify("+{$durationMinutes} minutes");

            // Check for overlapping sessions
            $this->checkForOverlappingSessions($match->provider, $scheduledStart, $scheduledEnd);
            $this->checkForOverlappingSessions($learner, $scheduledStart, $scheduledEnd);

            $session = Session::create([
                'match_id' => $match->id,
                'teacher_id' => $match->provider_id,
                'learner_id' => $match->requester_id,
                'skill_id' => $match->skill_id,
                'status' => SessionStatus::Pending,
                'scheduled_start' => $scheduledStart,
                'scheduled_end' => $scheduledEnd,
                'duration_minutes' => $durationMinutes,
                'hourly_rate' => $hourlyRate,
                'total_credits' => $creditCalculation['total_credits'],
                'notes' => $notes,
            ]);

            // Create pending escrow
            $this->escrowService->createPendingEscrow($session);

            // Update match status
            $match->update(['status' => MatchStatus::Converted]);

            return $session;
        });
    }

    /**
     * Confirm a pending session (teacher action).
     */
    public function confirm(Session $session, User $teacher): Session
    {
        return DB::transaction(function () use ($session, $teacher) {
            if ($session->teacher_id !== $teacher->id) {
                throw new \DomainException('Only the teacher can confirm this session');
            }

            if (!$session->canTransitionTo(SessionStatus::Confirmed)) {
                throw new \DomainException('Session cannot be confirmed from current state');
            }

            // Hold credits in escrow
            $escrow = $session->escrow;
            $this->escrowService->holdCredits($escrow);

            // Generate meeting URL
            $meetingUrl = $this->generateMeetingUrl($session);

            $session->update([
                'status' => SessionStatus::Confirmed,
                'meeting_url' => $meetingUrl,
            ]);

            return $session->fresh();
        });
    }

    /**
     * Start a session.
     */
    public function start(Session $session, User $user): Session
    {
        return DB::transaction(function () use ($session, $user) {
            if ($session->getRoleForUser($user) === null) {
                throw new \DomainException('User is not part of this session');
            }

            if (!$session->canTransitionTo(SessionStatus::InProgress)) {
                throw new \DomainException('Session cannot be started from current state');
            }

            $session->update([
                'status' => SessionStatus::InProgress,
                'actual_start' => now(),
            ]);

            return $session->fresh();
        });
    }

    /**
     * Complete a session.
     */
    public function complete(Session $session, User $user, ?int $actualDuration = null, ?string $notes = null): Session
    {
        return DB::transaction(function () use ($session, $user, $actualDuration, $notes) {
            if ($session->getRoleForUser($user) === null) {
                throw new \DomainException('User is not part of this session');
            }

            if (!$session->canTransitionTo(SessionStatus::Completed)) {
                throw new \DomainException('Session cannot be completed from current state');
            }

            $actualDuration = $actualDuration ?? $session->duration_minutes;

            // Recalculate credits if actual duration differs
            $finalCredits = $session->total_credits;
            if ($actualDuration !== $session->duration_minutes) {
                $creditCalculation = $this->creditEngine->calculateSessionCredits(
                    $actualDuration, 
                    (float) $session->hourly_rate
                );
                $finalCredits = $creditCalculation['total_credits'];
            }

            $session->update([
                'status' => SessionStatus::Completed,
                'actual_end' => now(),
                'actual_duration_minutes' => $actualDuration,
                'notes' => $notes ?? $session->notes,
            ]);

            return $session->fresh();
        });
    }

    /**
     * Cancel a session.
     */
    public function cancel(Session $session, User $user, string $reason): Session
    {
        return DB::transaction(function () use ($session, $user, $reason) {
            $role = $session->getRoleForUser($user);
            if ($role === null) {
                throw new \DomainException('User is not part of this session');
            }

            if (!$session->canTransitionTo(SessionStatus::Cancelled)) {
                throw new \DomainException('Session cannot be cancelled from current state');
            }

            // Calculate refund
            $refundCalculation = $this->creditEngine->calculateCancellationRefund($session, $user);

            // Process escrow refund if held
            $escrow = $session->escrow;
            if ($escrow && $escrow->isActive()) {
                if ($refundCalculation['refund_percentage'] === 100) {
                    $this->escrowService->refundCredits($escrow);
                } else {
                    $this->escrowService->refundCredits($escrow, $refundCalculation['refund_percentage']);
                }
            }

            $session->update([
                'status' => SessionStatus::Cancelled,
                'cancelled_by' => $user->id,
                'cancellation_reason' => $reason,
            ]);

            return $session->fresh();
        });
    }

    /**
     * Report a no-show.
     */
    public function reportNoShow(Session $session, User $reporter, int $waitedMinutes, ?string $notes = null): Session
    {
        return DB::transaction(function () use ($session, $reporter, $waitedMinutes, $notes) {
            $role = $session->getRoleForUser($reporter);
            if ($role === null) {
                throw new \DomainException('User is not part of this session');
            }

            if (!$session->canTransitionTo(SessionStatus::NoShow)) {
                throw new \DomainException('Cannot report no-show from current state');
            }

            // Determine who didn't show up
            $noShowUser = $role === 'teacher' ? $session->learner : $session->teacher;

            // Full refund if teacher no-show, no refund if learner no-show
            $escrow = $session->escrow;
            if ($escrow && $escrow->isActive()) {
                if ($role === 'learner') {
                    // Teacher no-show - full refund to learner
                    $this->escrowService->refundCredits($escrow, 100);
                } else {
                    // Learner no-show - release to teacher
                    $this->escrowService->releaseCredits($escrow);
                }
            }

            $session->update([
                'status' => SessionStatus::NoShow,
                'notes' => $notes,
            ]);

            return $session->fresh();
        });
    }

    /**
     * Reschedule a session.
     */
    public function reschedule(
        Session $session, 
        User $user, 
        \DateTimeInterface $newScheduledStart,
        string $reason
    ): Session {
        return DB::transaction(function () use ($session, $user, $newScheduledStart, $reason) {
            if ($session->getRoleForUser($user) === null) {
                throw new \DomainException('User is not part of this session');
            }

            if (!in_array($session->status, [SessionStatus::Pending, SessionStatus::Confirmed])) {
                throw new \DomainException('Session cannot be rescheduled from current state');
            }

            $newScheduledEnd = (clone $newScheduledStart)->modify("+{$session->duration_minutes} minutes");

            // Check for overlapping sessions
            $this->checkForOverlappingSessions($session->teacher, $newScheduledStart, $newScheduledEnd, $session->id);
            $this->checkForOverlappingSessions($session->learner, $newScheduledStart, $newScheduledEnd, $session->id);

            // Reset to pending for re-confirmation
            $session->update([
                'scheduled_start' => $newScheduledStart,
                'scheduled_end' => $newScheduledEnd,
                'status' => SessionStatus::Pending,
                'notes' => ($session->notes ? $session->notes . "\n\n" : '') . "Rescheduled: {$reason}",
            ]);

            return $session->fresh();
        });
    }

    /**
     * Check for overlapping sessions.
     */
    private function checkForOverlappingSessions(
        User $user, 
        \DateTimeInterface $start, 
        \DateTimeInterface $end,
        ?string $excludeSessionId = null
    ): void {
        $query = Session::where(function ($q) use ($user) {
            $q->where('teacher_id', $user->id)
              ->orWhere('learner_id', $user->id);
        })
        ->whereIn('status', [SessionStatus::Pending, SessionStatus::Confirmed, SessionStatus::InProgress])
        ->where(function ($q) use ($start, $end) {
            $q->whereBetween('scheduled_start', [$start, $end])
              ->orWhereBetween('scheduled_end', [$start, $end])
              ->orWhere(function ($q) use ($start, $end) {
                  $q->where('scheduled_start', '<=', $start)
                    ->where('scheduled_end', '>=', $end);
              });
        });

        if ($excludeSessionId) {
            $query->where('id', '!=', $excludeSessionId);
        }

        if ($query->exists()) {
            throw new \DomainException('Session overlaps with existing booking');
        }
    }

    /**
     * Generate a meeting URL for the session.
     */
    private function generateMeetingUrl(Session $session): string
    {
        $code = Str::random(12);
        return "https://meet.skillswap.com/{$code}";
    }
}
