<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Enums\DisputeStatus;
use App\Enums\SessionStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Dispute\CreateDisputeRequest;
use App\Http\Requests\Dispute\AddMessageRequest;
use App\Http\Resources\DisputeResource;
use App\Http\Resources\DisputeMessageResource;
use App\Models\Dispute;
use App\Models\DisputeMessage;
use App\Models\Session;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DisputeController extends Controller
{
    public function store(CreateDisputeRequest $request, string $sessionId): JsonResponse
    {
        $user = $request->user();
        $session = Session::findOrFail($sessionId);

        if ($session->getRoleForUser($user) === null) {
            return response()->json([
                'error' => [
                    'code' => 'FORBIDDEN',
                    'message' => 'You are not part of this session',
                ],
            ], 403);
        }

        if ($session->status !== SessionStatus::Completed) {
            return response()->json([
                'error' => [
                    'code' => 'VALIDATION_ERROR',
                    'message' => 'Can only dispute completed sessions',
                ],
            ], 422);
        }

        $dispute = DB::transaction(function () use ($session, $user, $request) {
            $dispute = Dispute::create([
                'session_id' => $session->id,
                'initiated_by' => $user->id,
                'reason' => $request->reason,
                'description' => $request->description,
                'status' => DisputeStatus::Open,
            ]);

            // Update session status
            $session->update(['status' => SessionStatus::Disputed]);

            // Update escrow with dispute reference
            if ($session->escrow) {
                $session->escrow->update(['dispute_id' => $dispute->id]);
            }

            // Add initial system message
            DisputeMessage::create([
                'dispute_id' => $dispute->id,
                'from_type' => 'system',
                'content' => 'Dispute opened',
            ]);

            return $dispute;
        });

        return response()->json([
            'data' => new DisputeResource($dispute->load(['session', 'initiator'])),
            'meta' => [
                'message' => 'Dispute filed. The other party will be notified.',
                'escrow_status' => 'held',
                'expected_resolution' => now()->addDays(7)->toIso8601String(),
            ],
        ], 201);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $user = $request->user();
        $dispute = Dispute::with(['session.skill', 'initiator', 'messages'])
            ->findOrFail($id);

        // Verify user is part of the session
        if ($dispute->session->getRoleForUser($user) === null) {
            return response()->json([
                'error' => [
                    'code' => 'FORBIDDEN',
                    'message' => 'You are not part of this dispute',
                ],
            ], 403);
        }

        return response()->json([
            'data' => new DisputeResource($dispute),
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $query = Dispute::whereHas('session', function ($q) use ($user) {
            $q->where('teacher_id', $user->id)
              ->orWhere('learner_id', $user->id);
        })
        ->with(['session.skill']);

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        $disputes = $query->orderByDesc('created_at')
            ->paginate($request->integer('per_page', 20));

        return response()->json([
            'data' => DisputeResource::collection($disputes),
            'meta' => [
                'pagination' => [
                    'current_page' => $disputes->currentPage(),
                    'per_page' => $disputes->perPage(),
                    'total_pages' => $disputes->lastPage(),
                    'total_count' => $disputes->total(),
                    'has_next' => $disputes->hasMorePages(),
                    'has_prev' => $disputes->currentPage() > 1,
                ],
            ],
        ]);
    }

    public function addMessage(AddMessageRequest $request, string $id): JsonResponse
    {
        $user = $request->user();
        $dispute = Dispute::findOrFail($id);

        if ($dispute->session->getRoleForUser($user) === null) {
            return response()->json([
                'error' => [
                    'code' => 'FORBIDDEN',
                    'message' => 'You are not part of this dispute',
                ],
            ], 403);
        }

        if ($dispute->isFinal()) {
            return response()->json([
                'error' => [
                    'code' => 'VALIDATION_ERROR',
                    'message' => 'Cannot add messages to resolved disputes',
                ],
            ], 422);
        }

        $fromType = $dispute->initiated_by === $user->id ? 'initiator' : 'respondent';

        $message = DisputeMessage::create([
            'dispute_id' => $dispute->id,
            'user_id' => $user->id,
            'from_type' => $fromType,
            'content' => $request->content,
            'attachments' => $request->attachments ?? [],
        ]);

        return response()->json([
            'data' => new DisputeMessageResource($message),
        ], 201);
    }
}
