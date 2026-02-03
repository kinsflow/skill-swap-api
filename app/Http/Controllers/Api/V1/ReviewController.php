<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Review\CreateReviewRequest;
use App\Http\Resources\ReviewResource;
use App\Models\Session;
use App\Services\ReviewService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function __construct(
        private readonly ReviewService $reviewService
    ) {}

    public function store(CreateReviewRequest $request, string $sessionId): JsonResponse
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

        try {
            $review = $this->reviewService->createReview(
                session: $session,
                reviewer: $user,
                rating: $request->rating,
                communicationRating: $request->communication_rating,
                knowledgeRating: $request->knowledge_rating,
                punctualityRating: $request->punctuality_rating,
                comment: $request->comment,
                isPublic: $request->boolean('is_public', true)
            );

            // Check if escrow was released
            $escrowReleased = $session->escrow && 
                              $session->escrow->fresh()->status->value === 'released';

            return response()->json([
                'data' => new ReviewResource($review->load(['reviewer', 'session.skill'])),
                'meta' => [
                    'message' => 'Review submitted successfully',
                    'escrow_released' => $escrowReleased,
                    'credits_transferred' => $escrowReleased 
                        ? (float) $session->escrow->released_amount 
                        : null,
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

    public function index(Request $request, string $sessionId): JsonResponse
    {
        $session = Session::findOrFail($sessionId);
        $reviews = $session->reviews()
            ->with(['reviewer'])
            ->where('is_public', true)
            ->get();

        return response()->json([
            'data' => ReviewResource::collection($reviews),
        ]);
    }
}
