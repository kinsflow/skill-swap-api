<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function search(Request $request): JsonResponse
    {
        $request->validate([
            'q' => 'required|string|min:2|max:100',
            'type' => 'in:all,users,skills',
            'limit' => 'integer|min:1|max:20',
        ]);

        $query = $request->q;
        $type = $request->get('type', 'all');
        $limit = $request->integer('limit', 5);

        $results = [
            'users' => [],
            'skills' => [],
        ];

        if ($type === 'all' || $type === 'users') {
            $users = User::where('status', UserStatus::Active)
                ->where(function ($q) use ($query) {
                    $q->where('username', 'like', "%{$query}%")
                      ->orWhere('display_name', 'like', "%{$query}%");
                })
                ->with(['skillOffers.skill'])
                ->limit($limit)
                ->get();

            $results['users'] = $users->map(fn ($user) => [
                'id' => $user->id,
                'type' => 'user',
                'username' => $user->username,
                'display_name' => $user->display_name,
                'avatar_url' => $user->avatar_url,
                'reputation_score' => (float) $user->reputation_score,
                'skills_preview' => $user->skillOffers->take(3)->pluck('skill.name'),
            ]);
        }

        if ($type === 'all' || $type === 'skills') {
            $skills = Skill::where('is_active', true)
                ->where('name', 'like', "%{$query}%")
                ->with('category')
                ->limit($limit)
                ->get();

            $results['skills'] = $skills->map(fn ($skill) => [
                'id' => $skill->id,
                'type' => 'skill',
                'name' => $skill->name,
                'slug' => $skill->slug,
                'category' => $skill->category->name,
                'providers_count' => $skill->providers()->count(),
            ]);
        }

        return response()->json([
            'data' => $results,
            'meta' => [
                'query' => $query,
                'counts' => [
                    'users' => count($results['users']),
                    'skills' => count($results['skills']),
                ],
            ],
        ]);
    }
}
