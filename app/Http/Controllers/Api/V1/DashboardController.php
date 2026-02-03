<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Enums\SessionStatus;
use App\Http\Controllers\Controller;
use App\Services\ReviewService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(
        private readonly ReviewService $reviewService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user()->load('wallet');

        // Get wallet summary
        $wallet = [
            'available_balance' => (float) $user->wallet->available_balance,
            'escrowed_balance' => (float) $user->wallet->escrowed_balance,
            'pending_earnings' => (float) $user->wallet->escrowsAsPayee()
                ->whereIn('status', ['pending', 'held'])
                ->sum('amount'),
        ];

        // Get upcoming sessions
        $upcomingSessions = $user->sessionsAsTeacher()
            ->whereIn('status', [SessionStatus::Pending, SessionStatus::Confirmed])
            ->where('scheduled_start', '>', now())
            ->with(['learner', 'skill'])
            ->orderBy('scheduled_start')
            ->take(5)
            ->get()
            ->merge(
                $user->sessionsAsLearner()
                    ->whereIn('status', [SessionStatus::Pending, SessionStatus::Confirmed])
                    ->where('scheduled_start', '>', now())
                    ->with(['teacher', 'skill'])
                    ->orderBy('scheduled_start')
                    ->take(5)
                    ->get()
            )
            ->sortBy('scheduled_start')
            ->take(5)
            ->map(fn ($session) => [
                'id' => $session->id,
                'skill_name' => $session->skill->name,
                'other_user' => [
                    'username' => $session->teacher_id === $user->id 
                        ? $session->learner->username 
                        : $session->teacher->username,
                    'display_name' => $session->teacher_id === $user->id 
                        ? $session->learner->display_name 
                        : $session->teacher->display_name,
                ],
                'my_role' => $session->getRoleForUser($user),
                'scheduled_start' => $session->scheduled_start->toIso8601String(),
                'status' => $session->status->value,
            ])
            ->values();

        // Pending actions
        $pendingActions = [
            'matches_awaiting_response' => $user->matchesAsProvider()
                ->where('status', 'pending')
                ->where('provider_action', 'pending')
                ->count(),
            'sessions_awaiting_confirmation' => $user->sessionsAsTeacher()
                ->where('status', 'pending')
                ->count(),
            'reviews_to_write' => $this->reviewService->getPendingReviews($user)->count(),
        ];

        // Recent activity
        $recentActivity = collect();
        
        // Recent completed sessions
        $user->sessionsAsTeacher()
            ->where('status', 'completed')
            ->where('updated_at', '>=', now()->subDays(7))
            ->with(['learner', 'skill'])
            ->get()
            ->each(function ($session) use ($recentActivity) {
                $recentActivity->push([
                    'type' => 'session_completed',
                    'description' => "Completed {$session->skill->name} session with @{$session->learner->username}",
                    'created_at' => $session->updated_at->toIso8601String(),
                ]);
            });

        // Stats for current month
        $monthStart = now()->startOfMonth();
        $sessionsTaughtThisMonth = $user->sessionsAsTeacher()
            ->where('status', 'completed')
            ->where('updated_at', '>=', $monthStart)
            ->count();
        $sessionsLearnedThisMonth = $user->sessionsAsLearner()
            ->where('status', 'completed')
            ->where('updated_at', '>=', $monthStart)
            ->count();

        $creditsEarnedThisMonth = $user->wallet->transactions()
            ->where('type', 'session_earned')
            ->where('created_at', '>=', $monthStart)
            ->sum('amount');
        $creditsSpentThisMonth = abs($user->wallet->transactions()
            ->where('type', 'session_spent')
            ->where('created_at', '>=', $monthStart)
            ->sum('amount'));

        return response()->json([
            'data' => [
                'wallet' => $wallet,
                'upcoming_sessions' => $upcomingSessions,
                'pending_actions' => $pendingActions,
                'recent_activity' => $recentActivity->sortByDesc('created_at')->take(5)->values(),
                'stats' => [
                    'sessions_this_month' => [
                        'taught' => $sessionsTaughtThisMonth,
                        'learned' => $sessionsLearnedThisMonth,
                    ],
                    'credits_this_month' => [
                        'earned' => (float) $creditsEarnedThisMonth,
                        'spent' => (float) $creditsSpentThisMonth,
                    ],
                ],
            ],
        ]);
    }
}
