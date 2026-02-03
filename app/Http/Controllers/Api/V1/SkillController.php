<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\SkillResource;
use App\Http\Resources\UserSkillResource;
use App\Models\Skill;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SkillController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Skill::query()
            ->where('is_active', true)
            ->with('category');

        if ($request->has('category')) {
            $query->whereHas('category', fn ($q) => $q->where('slug', $request->category));
        }

        if ($request->has('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        $skills = $query->orderBy('name')
            ->paginate($request->integer('per_page', 20));

        return response()->json([
            'data' => SkillResource::collection($skills),
            'meta' => [
                'pagination' => [
                    'current_page' => $skills->currentPage(),
                    'per_page' => $skills->perPage(),
                    'total_pages' => $skills->lastPage(),
                    'total_count' => $skills->total(),
                    'has_next' => $skills->hasMorePages(),
                    'has_prev' => $skills->currentPage() > 1,
                ],
            ],
        ]);
    }

    public function show(string $slug): JsonResponse
    {
        $skill = Skill::where('slug', $slug)
            ->where('is_active', true)
            ->with('category')
            ->firstOrFail();

        $stats = [
            'providers_count' => $skill->providers()->count(),
            'seekers_count' => $skill->seekers()->count(),
            'average_rate' => round($skill->providers()->avg('hourly_rate') ?? 0, 2),
            'sessions_completed' => $skill->sessions()->where('status', 'completed')->count(),
        ];

        return response()->json([
            'data' => (new SkillResource($skill))->withStats($stats),
        ]);
    }

    public function providers(Request $request, string $slug): JsonResponse
    {
        $skill = Skill::where('slug', $slug)->firstOrFail();

        $query = $skill->providers()
            ->with(['user'])
            ->where('is_active', true);

        if ($request->has('proficiency')) {
            $query->where('proficiency_level', $request->proficiency);
        }

        if ($request->has('max_rate')) {
            $query->where('hourly_rate', '<=', $request->max_rate);
        }

        if ($request->has('min_rating')) {
            $query->whereHas('user', fn ($q) => $q->where('reputation_score', '>=', $request->min_rating));
        }

        $sortField = match ($request->get('sort')) {
            'rating' => 'users.reputation_score',
            'rate' => 'hourly_rate',
            'experience' => 'years_experience',
            default => 'hourly_rate',
        };

        $providers = $query->orderBy($sortField)
            ->paginate($request->integer('per_page', 20));

        return response()->json([
            'data' => UserSkillResource::collection($providers),
            'meta' => [
                'pagination' => [
                    'current_page' => $providers->currentPage(),
                    'per_page' => $providers->perPage(),
                    'total_pages' => $providers->lastPage(),
                    'total_count' => $providers->total(),
                    'has_next' => $providers->hasMorePages(),
                    'has_prev' => $providers->currentPage() > 1,
                ],
            ],
        ]);
    }
}
