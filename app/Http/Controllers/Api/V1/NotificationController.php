<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\NotificationResource;
use App\Models\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = $request->user()->notifications()->orderByDesc('created_at');

        if ($request->boolean('unread_only')) {
            $query->whereNull('read_at');
        }

        if ($request->has('type')) {
            $query->where('type', $request->type);
        }

        $notifications = $query->paginate($request->integer('per_page', 20));
        $unreadCount = $request->user()->notifications()->whereNull('read_at')->count();

        return response()->json([
            'data' => NotificationResource::collection($notifications),
            'meta' => [
                'unread_count' => $unreadCount,
                'pagination' => [
                    'current_page' => $notifications->currentPage(),
                    'per_page' => $notifications->perPage(),
                    'total_pages' => $notifications->lastPage(),
                    'total_count' => $notifications->total(),
                    'has_next' => $notifications->hasMorePages(),
                    'has_prev' => $notifications->currentPage() > 1,
                ],
            ],
        ]);
    }

    public function markRead(Request $request): JsonResponse
    {
        $request->validate([
            'notification_ids' => 'array',
            'notification_ids.*' => 'uuid',
            'all' => 'boolean',
        ]);

        $user = $request->user();
        $markedCount = 0;

        if ($request->boolean('all')) {
            $markedCount = $user->notifications()
                ->whereNull('read_at')
                ->update(['read_at' => now()]);
        } elseif ($request->has('notification_ids')) {
            $markedCount = $user->notifications()
                ->whereIn('id', $request->notification_ids)
                ->whereNull('read_at')
                ->update(['read_at' => now()]);
        }

        $unreadCount = $user->notifications()->whereNull('read_at')->count();

        return response()->json([
            'meta' => [
                'marked_count' => $markedCount,
                'unread_count' => $unreadCount,
            ],
        ]);
    }

    public function settings(Request $request): JsonResponse
    {
        // TODO: Implement notification settings from user preferences table
        return response()->json([
            'data' => [
                'email' => [
                    'match_new' => true,
                    'session_confirmed' => true,
                    'session_reminder' => true,
                    'review_received' => true,
                    'dispute_update' => true,
                    'credits_received' => false,
                    'marketing' => false,
                ],
                'push' => [
                    'match_new' => true,
                    'session_confirmed' => true,
                    'session_reminder' => true,
                    'review_received' => true,
                    'dispute_update' => true,
                    'credits_received' => true,
                ],
                'reminder_timing_minutes' => 60,
            ],
        ]);
    }

    public function updateSettings(Request $request): JsonResponse
    {
        // TODO: Implement notification settings update
        return response()->json([
            'data' => $request->all(),
        ]);
    }
}
