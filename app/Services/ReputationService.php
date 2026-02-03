<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Review;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * ReputationService
 * 
 * Calculates and updates user reputation scores based on
 * ratings, completion rate, response rate, and tenure.
 */
class ReputationService
{
    private const WEIGHT_RATING = 0.60;
    private const WEIGHT_COMPLETION_RATE = 0.20;
    private const WEIGHT_RESPONSE_RATE = 0.10;
    private const WEIGHT_TENURE = 0.10;

    private const TENURE_MAX_DAYS = 365;

    /**
     * Calculate and update reputation score for a user.
     */
    public function calculateReputation(User $user): float
    {
        $ratingScore = $this->calculateRatingScore($user);
        $completionScore = $this->calculateCompletionScore($user);
        $responseScore = $this->calculateResponseScore($user);
        $tenureScore = $this->calculateTenureScore($user);

        $reputationScore = round(
            ($ratingScore * self::WEIGHT_RATING) +
            ($completionScore * self::WEIGHT_COMPLETION_RATE) +
            ($responseScore * self::WEIGHT_RESPONSE_RATE) +
            ($tenureScore * self::WEIGHT_TENURE),
            2
        );

        $user->update(['reputation_score' => $reputationScore]);

        return $reputationScore;
    }

    /**
     * Calculate rating score component (0-5).
     */
    private function calculateRatingScore(User $user): float
    {
        $avgRating = $user->reviewsReceived()
            ->where('is_public', true)
            ->avg('rating');

        return $avgRating ?? 0.0;
    }

    /**
     * Calculate completion rate score (0-5).
     */
    private function calculateCompletionScore(User $user): float
    {
        $totalSessions = $user->sessionsAsTeacher()->count() + $user->sessionsAsLearner()->count();
        
        if ($totalSessions === 0) {
            return 2.5; // Neutral score for new users
        }

        $completedSessions = $user->sessionsAsTeacher()
            ->where('status', 'completed')
            ->count() +
            $user->sessionsAsLearner()
            ->where('status', 'completed')
            ->count();

        $completionRate = $completedSessions / $totalSessions;

        return $completionRate * 5;
    }

    /**
     * Calculate response rate score (0-5).
     */
    private function calculateResponseScore(User $user): float
    {
        $receivedMatches = $user->matchesAsProvider()->count();
        
        if ($receivedMatches === 0) {
            return 2.5; // Neutral score
        }

        $respondedMatches = $user->matchesAsProvider()
            ->whereNotNull('provider_action')
            ->where('provider_action', '!=', 'pending')
            ->count();

        $responseRate = $respondedMatches / $receivedMatches;

        return $responseRate * 5;
    }

    /**
     * Calculate tenure score (0-5).
     */
    private function calculateTenureScore(User $user): float
    {
        $daysSinceRegistration = $user->created_at->diffInDays(now());
        $tenureFactor = min(1.0, $daysSinceRegistration / self::TENURE_MAX_DAYS);

        return $tenureFactor * 5;
    }

    /**
     * Get detailed rating breakdown for a user.
     */
    public function getRatingBreakdown(User $user): array
    {
        $reviews = $user->reviewsReceived()->where('is_public', true);

        $breakdown = [
            'overall_rating' => round($reviews->avg('rating') ?? 0, 2),
            'total_reviews' => $reviews->count(),
            'rating_breakdown' => [
                '5' => (clone $reviews)->where('rating', 5)->count(),
                '4' => (clone $reviews)->where('rating', 4)->count(),
                '3' => (clone $reviews)->where('rating', 3)->count(),
                '2' => (clone $reviews)->where('rating', 2)->count(),
                '1' => (clone $reviews)->where('rating', 1)->count(),
            ],
            'category_ratings' => [
                'communication' => round($reviews->whereNotNull('communication_rating')->avg('communication_rating') ?? 0, 2),
                'knowledge' => round($reviews->whereNotNull('knowledge_rating')->avg('knowledge_rating') ?? 0, 2),
                'punctuality' => round($reviews->whereNotNull('punctuality_rating')->avg('punctuality_rating') ?? 0, 2),
            ],
        ];

        // Ratings as teacher vs learner
        $teacherReviews = $user->reviewsReceived()
            ->where('is_public', true)
            ->where('role', 'learner'); // Learner reviews the teacher
        
        $learnerReviews = $user->reviewsReceived()
            ->where('is_public', true)
            ->where('role', 'teacher'); // Teacher reviews the learner

        $breakdown['as_teacher'] = [
            'rating' => round($teacherReviews->avg('rating') ?? 0, 2),
            'count' => $teacherReviews->count(),
        ];

        $breakdown['as_learner'] = [
            'rating' => round($learnerReviews->avg('rating') ?? 0, 2),
            'count' => $learnerReviews->count(),
        ];

        return $breakdown;
    }

    /**
     * Determine badges for a user.
     */
    public function calculateBadges(User $user): array
    {
        $badges = [];

        // Verified
        if ($user->isEmailVerified()) {
            $badges[] = 'verified';
        }

        // Top Rated
        $reviewCount = $user->reviewsReceived()->count();
        if ($user->reputation_score >= 4.8 && $reviewCount >= 10) {
            $badges[] = 'top_rated';
        }

        // Responsive
        $responseRate = $this->calculateResponseScore($user) / 5;
        if ($responseRate >= 0.95) {
            $badges[] = 'responsive';
        }

        // Reliable
        $completionRate = $this->calculateCompletionScore($user) / 5;
        if ($completionRate >= 0.98) {
            $badges[] = 'reliable';
        }

        // Mentor
        if ($user->total_sessions_taught >= 50) {
            $badges[] = 'mentor';
        }

        // Scholar
        if ($user->total_sessions_learned >= 50) {
            $badges[] = 'scholar';
        }

        // Veteran
        if ($user->created_at->diffInDays(now()) >= 365) {
            $badges[] = 'veteran';
        }

        return $badges;
    }
}
