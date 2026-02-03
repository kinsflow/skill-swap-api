<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ReviewerRole;
use App\Enums\SessionStatus;
use App\Models\Review;
use App\Models\Session;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * ReviewService
 * 
 * Handles review creation and triggers escrow release upon completion.
 */
class ReviewService
{
    public function __construct(
        private readonly EscrowService $escrowService,
        private readonly ReputationService $reputationService
    ) {}

    /**
     * Create a review for a completed session.
     */
    public function createReview(
        Session $session,
        User $reviewer,
        int $rating,
        ?int $communicationRating = null,
        ?int $knowledgeRating = null,
        ?int $punctualityRating = null,
        ?string $comment = null,
        bool $isPublic = true
    ): Review {
        return DB::transaction(function () use (
            $session, $reviewer, $rating, $communicationRating, 
            $knowledgeRating, $punctualityRating, $comment, $isPublic
        ) {
            // Validate session is completed
            if ($session->status !== SessionStatus::Completed) {
                throw new \DomainException('Can only review completed sessions');
            }

            // Validate reviewer is part of the session
            $role = $session->getRoleForUser($reviewer);
            if ($role === null) {
                throw new \DomainException('User is not part of this session');
            }

            // Check if review already exists
            $existingReview = Review::where('session_id', $session->id)
                ->where('reviewer_id', $reviewer->id)
                ->first();

            if ($existingReview) {
                throw new \DomainException('Review already submitted for this session');
            }

            // Determine reviewee
            $reviewee = $role === 'teacher' ? $session->learner : $session->teacher;
            $reviewerRole = $role === 'teacher' ? ReviewerRole::Teacher : ReviewerRole::Learner;

            $review = Review::create([
                'session_id' => $session->id,
                'reviewer_id' => $reviewer->id,
                'reviewee_id' => $reviewee->id,
                'role' => $reviewerRole,
                'rating' => $rating,
                'communication_rating' => $communicationRating,
                'knowledge_rating' => $knowledgeRating,
                'punctuality_rating' => $punctualityRating,
                'comment' => $comment,
                'is_public' => $isPublic,
            ]);

            // Update reviewee's reputation
            $this->reputationService->calculateReputation($reviewee);

            // Check if both reviews are submitted to release escrow
            $this->checkAndReleaseEscrow($session);

            return $review;
        });
    }

    /**
     * Check if both reviews are submitted and release escrow.
     */
    private function checkAndReleaseEscrow(Session $session): void
    {
        $reviewCount = $session->reviews()->count();
        $escrow = $session->escrow;

        // Release escrow if both reviews submitted or review window expired
        if ($escrow && $escrow->isActive()) {
            $reviewWindowExpired = $session->actual_end && 
                $session->actual_end->addHours(24)->isPast();

            if ($reviewCount >= 2 || $reviewWindowExpired) {
                $this->escrowService->releaseCredits($escrow);
            }
        }
    }

    /**
     * Get reviews needing to be written by a user.
     */
    public function getPendingReviews(User $user): \Illuminate\Database\Eloquent\Collection
    {
        return Session::where('status', SessionStatus::Completed)
            ->where(function ($query) use ($user) {
                $query->where('teacher_id', $user->id)
                      ->orWhere('learner_id', $user->id);
            })
            ->whereDoesntHave('reviews', function ($query) use ($user) {
                $query->where('reviewer_id', $user->id);
            })
            ->with(['skill', 'teacher', 'learner'])
            ->get();
    }
}
