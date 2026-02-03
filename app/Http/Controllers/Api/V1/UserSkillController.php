<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\UserSkill\StoreUserSkillRequest;
use App\Http\Requests\UserSkill\UpdateUserSkillRequest;
use App\Http\Resources\UserSkillResource;
use App\Models\UserSkill;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserSkillController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = $request->user()->skills()->with('skill');

        if ($request->has('type')) {
            $query->where('type', $request->type);
        }

        $skills = $query->get();

        return response()->json([
            'data' => UserSkillResource::collection($skills),
        ]);
    }

    public function store(StoreUserSkillRequest $request): JsonResponse
    {
        $userSkill = $request->user()->skills()->create($request->validated());

        return response()->json([
            'data' => new UserSkillResource($userSkill->load('skill')),
        ], 201);
    }

    public function update(UpdateUserSkillRequest $request, string $id): JsonResponse
    {
        $userSkill = $request->user()->skills()->findOrFail($id);
        $userSkill->update($request->validated());

        return response()->json([
            'data' => new UserSkillResource($userSkill->fresh()->load('skill')),
        ]);
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $userSkill = $request->user()->skills()->findOrFail($id);
        $userSkill->delete();

        return response()->json(null, 204);
    }
}
