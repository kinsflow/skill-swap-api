<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Enums\SessionStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Session\CancelSessionRequest;
use App\Http\Requests\Session\CompleteSessionRequest;
use App\Http\Requests\Session\CreateSessionRequest;
use App\Http\Requests\Session\NoShowRequest;
use App\Http\Requests\Session\RescheduleRequest;
use App\Http\Resources\SessionResource;
use App\Models\SkillMatch;
use App\Models\Session;
use App\Services\SessionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SessionController extends Controller
{
    public function __construct(
        private readonly SessionService $sessionService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $query = Session::where(function ($q) use ($user) {
            $q->where('teacher_id', $user->id)
              ->orWhere('learner_id', $user->id);
        })
        ->with(['teacher', 'learner', 'skill']);

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('role')) {
            if ($request->role === 'teacher') {
                $query->where('teacher_id', $user->id);
            } else {
                $query->where('learner_id', $user->id);
            }
        }

        if ($request->has('from_date')) {
            $query->where('scheduled_start', '>=', $request->from_date);
        }

        if ($request->has('to_date')) {
            $query->where('scheduled_start', '<=', $request->to_date);
        }

        $sessions = $query->orderByDesc('scheduled_start')
            ->paginate($request->integer('per_page', 20));

        $counts = [
            'upcoming' => Session::where(function ($q) use ($user) {
                $q->where('teacher_id', $user->id)->orWhere('learner_id', $user->id);
            })->whereIn('status', ['pending', 'confirmed'])->count(),
            'pending' => Session::where(function ($q) use ($user) {
                $q->where('teacher_id', $user->id)->orWhere('learner_id', $user->id);
            })->where('status', 'pending')->count(),
            'completed' => Session::where(function ($q) use ($user) {
                $q->where('teacher_id', $user->id)->orWhere('learner_id', $user->id);
            })->where('status', 'completed')->count(),
        ];

        return response()->json([
            'data' => SessionResource::collection($sessions),
            'meta' => [
                'counts' => $counts,
                'pagination' => [
                    'current_page' => $sessions->currentPage(),
                    'per_page' => $sessions->perPage(),
                    'total_pages' => $sessions->lastPage(),
                    'total_count' => $sessions->total(),
                    'has_next' => $sessions->hasMorePages(),
                    'has_prev' => $sessions->currentPage() > 1,
                ],
            ],
        ]);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $user = $request->user();
        $session = Session::with(['teacher', 'learner', 'skill', 'match', 'escrow'])
            ->findOrFail($id);

        if ($session->getRoleForUser($user) === null) {
            return response()->json([
                'error' => [
                    'code' => 'FORBIDDEN',
                    'message' => 'You are not part of this session',
                ],
            ], 403);
        }

        return response()->json([
            'data' => new SessionResource($session),
        ]);
    }

    public function store(CreateSessionRequest $request): JsonResponse
    {
        $user = $request->user();
        $match = SkillMatch::findOrFail($request->match_id);

        if ($match->requester_id !== $user->id) {
            return response()->json([
                'error' => [
                    'code' => 'FORBIDDEN',
                    'message' => 'Only the requester can create a session from this match',
                ],
            ], 403);
        }

        try {
            $session = $this->sessionService->createFromMatch(
                match: $match,
                requester: $user,
                scheduledStart: new \DateTime($request->scheduled_start),
                durationMinutes: $request->duration_minutes,
                notes: $request->notes
            );

            return response()->json([
                'data' => new SessionResource($session->load(['teacher', 'learner', 'skill', 'escrow'])),
                'meta' => [
                    'message' => 'Session request sent. Awaiting teacher confirmation.',
                    'credits_reserved' => (float) $session->total_credits,
                ],
            ], 201);
        } catch (\DomainException $e) {
            return response()->json([
                'error' => [
                    'code' => 'VALIDATION_ERROR',
                    'message' => $e->getMessage(),
                ],
            ], 422);
        }
    }

    public function confirm(Request $request, string $id): JsonResponse
    {
        $user = $request->user();
        $session = Session::findOrFail($id);

        try {
            $session = $this->sessionService->confirm($session, $user);

            return response()->json([
                'data' => new SessionResource($session->load(['teacher', 'learner', 'skill', 'escrow'])),
                'meta' => [
                    'message' => 'Session confirmed. Credits are now in escrow.',
                    'calendar_event' => [
                        'ics_url' => url("/api/v1/sessions/{$session->id}/calendar.ics"),
                    ],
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

    public function start(Request $request, string $id): JsonResponse
    {
        $user = $request->user();
        $session = Session::findOrFail($id);

        try {
            $session = $this->sessionService->start($session, $user);

            return response()->json([
                'data' => new SessionResource($session->load(['teacher', 'learner', 'skill'])),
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

    public function complete(CompleteSessionRequest $request, string $id): JsonResponse
    {
        $user = $request->user();
        $session = Session::findOrFail($id);

        try {
            $session = $this->sessionService->complete(
                session: $session,
                user: $user,
                actualDuration: $request->actual_duration_minutes,
                notes: $request->notes
            );

            return response()->json([
                'data' => new SessionResource($session->load(['teacher', 'learner', 'skill'])),
                'meta' => [
                    'message' => 'Session completed. Please leave a review.',
                    'escrow_status' => 'pending_release',
                    'review_deadline' => $session->actual_end?->addHours(24)->toIso8601String(),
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

    public function cancel(CancelSessionRequest $request, string $id): JsonResponse
    {
        $user = $request->user();
        $session = Session::findOrFail($id);

        try {
            $session = $this->sessionService->cancel($session, $user, $request->reason);

            return response()->json([
                'data' => new SessionResource($session->load(['teacher', 'learner', 'skill'])),
                'meta' => [
                    'refund' => [
                        'percentage' => 100, // TODO: Calculate based on time
                        'reason' => 'Session cancelled',
                    ],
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

    public function noShow(NoShowRequest $request, string $id): JsonResponse
    {
        $user = $request->user();
        $session = Session::findOrFail($id);

        try {
            $session = $this->sessionService->reportNoShow(
                session: $session,
                reporter: $user,
                waitedMinutes: $request->waited_minutes,
                notes: $request->notes
            );

            return response()->json([
                'data' => new SessionResource($session->load(['teacher', 'learner', 'skill'])),
                'meta' => [
                    'next_steps' => 'Full refund will be processed. The other party has been notified.',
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

    public function reschedule(RescheduleRequest $request, string $id): JsonResponse
    {
        $user = $request->user();
        $session = Session::findOrFail($id);

        try {
            $session = $this->sessionService->reschedule(
                session: $session,
                user: $user,
                newScheduledStart: new \DateTime($request->new_scheduled_start),
                reason: $request->reason
            );

            return response()->json([
                'data' => new SessionResource($session->load(['teacher', 'learner', 'skill'])),
                'meta' => [
                    'message' => 'Reschedule request sent. Awaiting confirmation.',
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
