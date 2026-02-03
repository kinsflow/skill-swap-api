<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\User\ChangePasswordRequest;
use App\Http\Requests\User\DeactivateAccountRequest;
use App\Http\Requests\User\UpdateUserRequest;
use App\Http\Resources\ReviewResource;
use App\Http\Resources\UserResource;
use App\Http\Resources\UserPublicResource;
use App\Models\User;
use App\Services\ReputationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    public function __construct(
        private readonly ReputationService $reputationService
    ) {}

    public function me(Request $request): JsonResponse
    {
        $user = $request->user()->load(['wallet']);

        return response()->json([
            'data' => new UserResource($user),
            'included' => [
                [
                    'id' => $user->wallet->id,
                    'type' => 'wallet',
                    'attributes' => [
                        'available_balance' => (float) $user->wallet->available_balance,
                        'escrowed_balance' => (float) $user->wallet->escrowed_balance,
                    ],
                ],
            ],
        ]);
    }

    public function update(UpdateUserRequest $request): JsonResponse
    {
        $user = $request->user();
        $user->update($request->validated());

        return response()->json([
            'data' => new UserResource($user->fresh()),
        ]);
    }

    public function uploadAvatar(Request $request): JsonResponse
    {
        $request->validate([
            'avatar' => 'required|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        $user = $request->user();
        $path = $request->file('avatar')->store('avatars', 'public');
        $user->update(['avatar_url' => asset('storage/' . $path)]);

        return response()->json([
            'data' => [
                'avatar_url' => $user->avatar_url,
            ],
        ]);
    }

    public function deleteAvatar(Request $request): JsonResponse
    {
        $user = $request->user();
        $user->update(['avatar_url' => null]);

        return response()->json(null, 204);
    }

    public function show(string $username): JsonResponse
    {
        $user = User::where('username', $username)
            ->where('status', UserStatus::Active)
            ->with(['skillOffers.skill', 'skillRequests.skill'])
            ->firstOrFail();

        $badges = $this->reputationService->calculateBadges($user);

        return response()->json([
            'data' => new UserPublicResource($user, $badges),
        ]);
    }

    public function reviews(Request $request, string $username): JsonResponse
    {
        $user = User::where('username', $username)->firstOrFail();

        $query = $user->reviewsReceived()
            ->where('is_public', true)
            ->with(['reviewer', 'session.skill']);

        if ($request->has('role')) {
            $query->where('role', $request->role);
        }

        $reviews = $query->orderByDesc('created_at')
            ->paginate($request->integer('per_page', 20));

        $aggregates = $this->reputationService->getRatingBreakdown($user);

        return response()->json([
            'data' => ReviewResource::collection($reviews),
            'meta' => [
                'aggregates' => $aggregates,
                'pagination' => [
                    'current_page' => $reviews->currentPage(),
                    'per_page' => $reviews->perPage(),
                    'total_pages' => $reviews->lastPage(),
                    'total_count' => $reviews->total(),
                    'has_next' => $reviews->hasMorePages(),
                    'has_prev' => $reviews->currentPage() > 1,
                ],
            ],
        ]);
    }

    public function changePassword(ChangePasswordRequest $request): JsonResponse
    {
        $user = $request->user();

        if (!Hash::check($request->current_password, $user->password)) {
            return response()->json([
                'error' => [
                    'code' => 'AUTH_CREDENTIALS_INVALID',
                    'message' => 'Current password is incorrect',
                ],
            ], 401);
        }

        $user->update([
            'password' => Hash::make($request->new_password),
        ]);

        return response()->json([
            'meta' => [
                'message' => 'Password changed successfully',
            ],
        ]);
    }

    public function deactivate(DeactivateAccountRequest $request): JsonResponse
    {
        $user = $request->user();

        if (!Hash::check($request->password, $user->password)) {
            return response()->json([
                'error' => [
                    'code' => 'AUTH_CREDENTIALS_INVALID',
                    'message' => 'Password is incorrect',
                ],
            ], 401);
        }

        $user->update(['status' => UserStatus::Inactive]);

        return response()->json([
            'meta' => [
                'message' => 'Account deactivated',
            ],
        ]);
    }

    public function statistics(Request $request): JsonResponse
    {
        $user = $request->user();
        $period = $request->get('period', 'month');

        $startDate = match ($period) {
            'week' => now()->subWeek(),
            'month' => now()->subMonth(),
            'year' => now()->subYear(),
            default => null,
        };

        $sessionsQuery = function ($query) use ($startDate) {
            if ($startDate) {
                $query->where('created_at', '>=', $startDate);
            }
        };

        $teacherSessions = $user->sessionsAsTeacher()->where($sessionsQuery)->get();
        $learnerSessions = $user->sessionsAsLearner()->where($sessionsQuery)->get();

        $creditsEarned = $user->wallet->transactions()
            ->where('type', 'session_earned')
            ->when($startDate, fn ($q) => $q->where('created_at', '>=', $startDate))
            ->sum('amount');

        $creditsSpent = abs($user->wallet->transactions()
            ->where('type', 'session_spent')
            ->when($startDate, fn ($q) => $q->where('created_at', '>=', $startDate))
            ->sum('amount'));

        return response()->json([
            'data' => [
                'period' => $period,
                'sessions' => [
                    'total' => $teacherSessions->count() + $learnerSessions->count(),
                    'as_teacher' => $teacherSessions->count(),
                    'as_learner' => $learnerSessions->count(),
                    'completed' => $teacherSessions->where('status', 'completed')->count() +
                                   $learnerSessions->where('status', 'completed')->count(),
                    'cancelled' => $teacherSessions->where('status', 'cancelled')->count() +
                                   $learnerSessions->where('status', 'cancelled')->count(),
                ],
                'credits' => [
                    'earned' => (float) $creditsEarned,
                    'spent' => (float) $creditsSpent,
                    'net' => (float) ($creditsEarned - $creditsSpent),
                ],
                'reputation' => [
                    'current_score' => (float) $user->reputation_score,
                ],
            ],
        ]);
    }
}
