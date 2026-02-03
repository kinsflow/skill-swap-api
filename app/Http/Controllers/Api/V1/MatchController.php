<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Enums\MatchAction;
use App\Enums\MatchType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Match\CreateMatchRequest;
use App\Http\Requests\Match\RespondMatchRequest;
use App\Http\Requests\Match\SearchMatchRequest;
use App\Http\Resources\MatchResource;
use App\Models\SkillMatch;
use App\Models\Skill;
use App\Models\User;
use App\Services\MatchingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MatchController extends Controller
{
    public function __construct(
        private readonly MatchingService $matchingService
    ) {}

    public function search(SearchMatchRequest $request): JsonResponse
    {
        $user = $request->user();
        $skill = Skill::findOrFail($request->skill_id);

        $filters = [
            'max_hourly_rate' => $request->filters['max_hourly_rate'] ?? null,
            'min_rating' => $request->filters['min_rating'] ?? null,
            'proficiency_levels' => $request->filters['proficiency_levels'] ?? null,
            'availability_days' => $request->filters['availability_days'] ?? null,
        ];

        $matches = $this->matchingService->findMatches(
            requester: $user,
            skill: $skill,
            filters: array_filter($filters),
            limit: $request->integer('limit', 20)
        );

        return response()->json([
            'data' => array_map(fn ($match) => [
                'id' => $match['provider']['id'],
                'type' => 'match_result',
                'attributes' => $match,
            ], $matches),
            'meta' => [
                'search_criteria' => $request->validated(),
                'total_results' => count($matches),
            ],
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $query = SkillMatch::where(function ($q) use ($user) {
            $q->where('requester_id', $user->id)
              ->orWhere('provider_id', $user->id);
        })
        ->with(['requester', 'provider', 'skill']);

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('type')) {
            if ($request->type === 'received') {
                $query->where('provider_id', $user->id);
            } else {
                $query->where('requester_id', $user->id);
            }
        }

        $matches = $query->orderByDesc('created_at')
            ->paginate($request->integer('per_page', 20));

        // Count by status
        $counts = [
            'pending' => SkillMatch::where(function ($q) use ($user) {
                $q->where('requester_id', $user->id)
                  ->orWhere('provider_id', $user->id);
            })->where('status', 'pending')->count(),
            'accepted' => SkillMatch::where(function ($q) use ($user) {
                $q->where('requester_id', $user->id)
                  ->orWhere('provider_id', $user->id);
            })->where('status', 'accepted')->count(),
            'declined' => SkillMatch::where(function ($q) use ($user) {
                $q->where('requester_id', $user->id)
                  ->orWhere('provider_id', $user->id);
            })->where('status', 'declined')->count(),
        ];

        return response()->json([
            'data' => MatchResource::collection($matches),
            'meta' => [
                'counts' => $counts,
                'pagination' => [
                    'current_page' => $matches->currentPage(),
                    'per_page' => $matches->perPage(),
                    'total_pages' => $matches->lastPage(),
                    'total_count' => $matches->total(),
                    'has_next' => $matches->hasMorePages(),
                    'has_prev' => $matches->currentPage() > 1,
                ],
            ],
        ]);
    }

    public function store(CreateMatchRequest $request): JsonResponse
    {
        $user = $request->user();
        $provider = User::findOrFail($request->provider_id);
        $skill = Skill::findOrFail($request->skill_id);

        try {
            $match = $this->matchingService->createMatch(
                requester: $user,
                provider: $provider,
                skill: $skill,
                type: MatchType::Direct,
                message: $request->message
            );

            return response()->json([
                'data' => new MatchResource($match->load(['requester', 'provider', 'skill'])),
            ], 201);
        } catch (\DomainException $e) {
            return response()->json([
                'error' => [
                    'code' => 'MATCH_ALREADY_EXISTS',
                    'message' => $e->getMessage(),
                ],
            ], 409);
        }
    }

    public function respond(RespondMatchRequest $request, string $id): JsonResponse
    {
        $user = $request->user();
        $match = SkillMatch::findOrFail($id);

        // Verify user is part of this match
        if ($match->getRoleForUser($user) === null) {
            return response()->json([
                'error' => [
                    'code' => 'FORBIDDEN',
                    'message' => 'You are not part of this match',
                ],
            ], 403);
        }

        try {
            $action = MatchAction::from($request->action);
            $match = $this->matchingService->respondToMatch($match, $user, $action);

            $nextStep = null;
            if ($match->status->value === 'accepted') {
                $nextStep = 'Create a session to start learning';
            }

            return response()->json([
                'data' => new MatchResource($match->fresh()->load(['requester', 'provider', 'skill'])),
                'meta' => [
                    'next_step' => $nextStep,
                    'session_url' => $nextStep ? '/v1/sessions' : null,
                ],
            ]);
        } catch (\DomainException $e) {
            return response()->json([
                'error' => [
                    'code' => 'INVALID_STATE_TRANSITION',
                    'message' => $e->getMessage(),
                ],
            ], 422);
        }
    }
}
