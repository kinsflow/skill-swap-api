<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\MatchAction;
use App\Enums\MatchStatus;
use App\Enums\MatchType;
use App\Enums\UserSkillType;
use App\Models\SkillMatch;
use App\Models\Skill;
use App\Models\User;
use App\Models\UserSkill;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * MatchingService
 * 
 * Implements the matching algorithm for connecting skill seekers with providers.
 * Calculates match scores based on multiple weighted factors.
 */
class MatchingService
{
    private const MATCH_EXPIRY_DAYS = 7;

    // Match score weights
    private const WEIGHT_SKILL_COMPATIBILITY = 0.40;
    private const WEIGHT_AVAILABILITY_OVERLAP = 0.25;
    private const WEIGHT_REPUTATION = 0.15;
    private const WEIGHT_RATE_COMPATIBILITY = 0.10;
    private const WEIGHT_MUTUAL_INTEREST = 0.10;

    /**
     * Find matches for a user seeking a specific skill.
     */
    public function findMatches(
        User $requester,
        Skill $skill,
        array $filters = [],
        int $limit = 20
    ): array {
        $query = UserSkill::query()
            ->with(['user.wallet', 'user.availability', 'skill.category'])
            ->where('skill_id', $skill->id)
            ->where('type', UserSkillType::Offer)
            ->where('is_active', true)
            ->where('user_id', '!=', $requester->id);

        // Apply filters
        if (isset($filters['max_hourly_rate'])) {
            $query->where('hourly_rate', '<=', $filters['max_hourly_rate']);
        }

        if (isset($filters['proficiency_levels'])) {
            $query->whereIn('proficiency_level', $filters['proficiency_levels']);
        }

        if (isset($filters['min_rating'])) {
            $query->whereHas('user', function ($q) use ($filters) {
                $q->where('reputation_score', '>=', $filters['min_rating']);
            });
        }

        $providers = $query->get();

        // Calculate match scores
        $matches = $providers->map(function (UserSkill $userSkill) use ($requester, $skill, $filters) {
            return $this->calculateMatchScore($requester, $userSkill, $skill, $filters);
        })
        ->filter(fn ($match) => $match['match_score'] > 0)
        ->sortByDesc('match_score')
        ->take($limit)
        ->values()
        ->all();

        return $matches;
    }

    /**
     * Calculate match score for a provider.
     */
    private function calculateMatchScore(
        User $requester,
        UserSkill $providerSkill,
        Skill $skill,
        array $filters = []
    ): array {
        $provider = $providerSkill->user;

        // Calculate individual score components
        $skillCompatibility = $this->calculateSkillCompatibility($skill, $providerSkill);
        $availabilityOverlap = $this->calculateAvailabilityOverlap($requester, $provider, $filters);
        $reputationFactor = $this->calculateReputationFactor($provider);
        $rateCompatibility = $this->calculateRateCompatibility($providerSkill, $filters);
        $mutualInterest = $this->calculateMutualInterest($requester, $provider);

        // Calculate weighted total score
        $matchScore = round(
            ($skillCompatibility * self::WEIGHT_SKILL_COMPATIBILITY) +
            ($availabilityOverlap * self::WEIGHT_AVAILABILITY_OVERLAP) +
            ($reputationFactor * self::WEIGHT_REPUTATION) +
            ($rateCompatibility * self::WEIGHT_RATE_COMPATIBILITY) +
            ($mutualInterest * self::WEIGHT_MUTUAL_INTEREST),
            4
        );

        return [
            'match_score' => $matchScore,
            'provider' => [
                'id' => $provider->id,
                'username' => $provider->username,
                'display_name' => $provider->display_name,
                'avatar_url' => $provider->avatar_url,
                'reputation_score' => (float) $provider->reputation_score,
                'total_reviews' => $provider->reviewsReceived()->count(),
            ],
            'user_skill' => [
                'id' => $providerSkill->id,
                'proficiency_level' => $providerSkill->proficiency_level->value,
                'hourly_rate' => (float) $providerSkill->hourly_rate,
                'years_experience' => $providerSkill->years_experience,
                'description' => $providerSkill->description,
            ],
            'compatibility' => [
                'skill_score' => $skillCompatibility,
                'availability_overlap_hours' => $this->getAvailabilityOverlapHours($requester, $provider),
                'timezone_difference_hours' => $this->getTimezoneDifference($requester, $provider),
                'mutual_interest' => $mutualInterest > 0,
                'mutual_skills' => $this->getMutualSkills($requester, $provider),
            ],
        ];
    }

    /**
     * Calculate skill compatibility score.
     */
    private function calculateSkillCompatibility(Skill $skill, UserSkill $providerSkill): float
    {
        // Exact match
        if ($providerSkill->skill_id === $skill->id) {
            return 1.0;
        }

        // Same category
        if ($providerSkill->skill->category_id === $skill->category_id) {
            return 0.6;
        }

        // Related category (parent/child)
        $providerCategory = $providerSkill->skill->category;
        $seekerCategory = $skill->category;

        if ($providerCategory->parent_id === $seekerCategory->id ||
            $seekerCategory->parent_id === $providerCategory->id) {
            return 0.3;
        }

        return 0.0;
    }

    /**
     * Calculate availability overlap score.
     */
    private function calculateAvailabilityOverlap(User $requester, User $provider, array $filters = []): float
    {
        $overlapHours = $this->getAvailabilityOverlapHours($requester, $provider, $filters);
        
        // Score = overlap_hours / 10, capped at 1.0
        return min(1.0, $overlapHours / 10);
    }

    /**
     * Get actual availability overlap hours.
     */
    private function getAvailabilityOverlapHours(User $requester, User $provider, array $filters = []): float
    {
        $requesterAvailability = $requester->availability()->where('is_active', true)->get();
        $providerAvailability = $provider->availability()->where('is_active', true)->get();

        if ($requesterAvailability->isEmpty() || $providerAvailability->isEmpty()) {
            return 5.0; // Default overlap if no availability set
        }

        $totalOverlapMinutes = 0;

        foreach ($requesterAvailability as $reqSlot) {
            // Filter by availability days if specified
            if (isset($filters['availability_days']) && 
                !in_array($reqSlot->day_of_week, $filters['availability_days'])) {
                continue;
            }

            foreach ($providerAvailability as $provSlot) {
                if ($reqSlot->day_of_week !== $provSlot->day_of_week) {
                    continue;
                }

                $reqStart = strtotime($reqSlot->start_time);
                $reqEnd = strtotime($reqSlot->end_time);
                $provStart = strtotime($provSlot->start_time);
                $provEnd = strtotime($provSlot->end_time);

                $overlapStart = max($reqStart, $provStart);
                $overlapEnd = min($reqEnd, $provEnd);

                if ($overlapEnd > $overlapStart) {
                    $totalOverlapMinutes += ($overlapEnd - $overlapStart) / 60;
                }
            }
        }

        return round($totalOverlapMinutes / 60, 1);
    }

    /**
     * Calculate timezone difference in hours.
     */
    private function getTimezoneDifference(User $requester, User $provider): int
    {
        try {
            $requesterTz = new \DateTimeZone($requester->timezone);
            $providerTz = new \DateTimeZone($provider->timezone);
            $now = new \DateTime('now', new \DateTimeZone('UTC'));
            
            $requesterOffset = $requesterTz->getOffset($now);
            $providerOffset = $providerTz->getOffset($now);
            
            return abs(($requesterOffset - $providerOffset) / 3600);
        } catch (\Exception $e) {
            return 0;
        }
    }

    /**
     * Calculate reputation factor score.
     */
    private function calculateReputationFactor(User $provider): float
    {
        // Normalize reputation (0-5) to 0-1
        return min(1.0, (float) $provider->reputation_score / 5);
    }

    /**
     * Calculate rate compatibility score.
     */
    private function calculateRateCompatibility(UserSkill $providerSkill, array $filters = []): float
    {
        if (!isset($filters['max_hourly_rate'])) {
            return 1.0; // No budget constraint
        }

        $maxRate = $filters['max_hourly_rate'];
        $providerRate = (float) $providerSkill->hourly_rate;

        if ($providerRate <= $maxRate) {
            // Within budget - higher score for lower rates
            return 1.0 - ($providerRate / $maxRate) * 0.3;
        }

        // Over budget
        $overageRatio = ($providerRate - $maxRate) / $maxRate;
        return max(0, 1.0 - $overageRatio);
    }

    /**
     * Calculate mutual interest score.
     */
    private function calculateMutualInterest(User $requester, User $provider): float
    {
        $score = 0.0;

        // Check if provider wants skills requester offers
        $requesterOffers = $requester->skillOffers()->pluck('skill_id');
        $providerRequests = $provider->skillRequests()->pluck('skill_id');
        
        if ($requesterOffers->intersect($providerRequests)->isNotEmpty()) {
            $score += 0.5;
        }

        // Check for reciprocal match potential
        $requesterRequests = $requester->skillRequests()->pluck('skill_id');
        $providerOffers = $provider->skillOffers()->pluck('skill_id');
        
        if ($requesterRequests->intersect($providerOffers)->count() > 1) {
            $score += 0.5;
        }

        return $score;
    }

    /**
     * Get mutual skills between users.
     */
    private function getMutualSkills(User $requester, User $provider): array
    {
        $requesterOffers = $requester->skillOffers()->with('skill')->get();
        $providerRequests = $provider->skillRequests()->pluck('skill_id');

        return $requesterOffers
            ->filter(fn ($us) => $providerRequests->contains($us->skill_id))
            ->map(fn ($us) => [
                'id' => $us->skill->id,
                'name' => $us->skill->name,
            ])
            ->values()
            ->all();
    }

    /**
     * Create a match between two users.
     */
    public function createMatch(
        User $requester,
        User $provider,
        Skill $skill,
        MatchType $type,
        float $matchScore = 0.0,
        ?string $message = null
    ): SkillMatch {
        return DB::transaction(function () use ($requester, $provider, $skill, $type, $matchScore, $message) {
            // Check for existing active match
            $existingMatch = SkillMatch::where('skill_id', $skill->id)
                ->where(function ($query) use ($requester, $provider) {
                    $query->where(function ($q) use ($requester, $provider) {
                        $q->where('requester_id', $requester->id)
                          ->where('provider_id', $provider->id);
                    })->orWhere(function ($q) use ($requester, $provider) {
                        $q->where('requester_id', $provider->id)
                          ->where('provider_id', $requester->id);
                    });
                })
                ->whereIn('status', [MatchStatus::Pending, MatchStatus::Accepted])
                ->first();

            if ($existingMatch) {
                throw new \DomainException('Match already exists between these users for this skill');
            }

            return SkillMatch::create([
                'requester_id' => $requester->id,
                'provider_id' => $provider->id,
                'skill_id' => $skill->id,
                'match_score' => $matchScore,
                'match_type' => $type,
                'status' => MatchStatus::Pending,
                'requester_action' => $type === MatchType::Direct 
                    ? MatchAction::Accepted 
                    : MatchAction::Pending,
                'provider_action' => MatchAction::Pending,
                'message' => $message,
                'expires_at' => now()->addDays(self::MATCH_EXPIRY_DAYS),
            ]);
        });
    }

    /**
     * Respond to a match.
     */
    public function respondToMatch(SkillMatch $match, User $user, MatchAction $action): SkillMatch
    {
        return DB::transaction(function () use ($match, $user, $action) {
            $match->lockForUpdate();

            if ($match->status !== MatchStatus::Pending) {
                throw new \DomainException('Match is no longer pending');
            }

            if ($match->isExpired()) {
                $match->update(['status' => MatchStatus::Expired]);
                throw new \DomainException('Match has expired');
            }

            $role = $match->getRoleForUser($user);
            if (!$role) {
                throw new \DomainException('User is not part of this match');
            }

            // Update the appropriate action field
            if ($role === 'requester') {
                $match->requester_action = $action;
            } else {
                $match->provider_action = $action;
            }

            // Determine overall match status
            if ($action === MatchAction::Declined) {
                $match->status = MatchStatus::Declined;
            } elseif ($match->bothAccepted()) {
                $match->status = MatchStatus::Accepted;
            }

            $match->save();

            return $match;
        });
    }

    /**
     * Process expired matches.
     */
    public function processExpiredMatches(): int
    {
        return SkillMatch::where('status', MatchStatus::Pending)
            ->where('expires_at', '<=', now())
            ->update(['status' => MatchStatus::Expired]);
    }

    /**
     * Generate algorithm-based matches for a user.
     */
    public function generateAlgorithmMatches(User $user, int $limit = 5): Collection
    {
        $userRequests = $user->skillRequests()->where('is_active', true)->get();
        $matches = collect();

        foreach ($userRequests as $userSkill) {
            $skillMatches = $this->findMatches($user, $userSkill->skill, [], $limit);
            
            foreach ($skillMatches as $matchData) {
                if ($matchData['match_score'] >= 0.5) {
                    try {
                        $provider = User::find($matchData['provider']['id']);
                        $match = $this->createMatch(
                            requester: $user,
                            provider: $provider,
                            skill: $userSkill->skill,
                            type: MatchType::Algorithm,
                            matchScore: $matchData['match_score']
                        );
                        $matches->push($match);
                    } catch (\DomainException $e) {
                        // Match already exists, skip
                        continue;
                    }
                }
            }

            if ($matches->count() >= $limit) {
                break;
            }
        }

        return $matches->take($limit);
    }
}
