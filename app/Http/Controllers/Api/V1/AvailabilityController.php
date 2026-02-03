<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Availability\SetAvailabilityRequest;
use App\Http\Resources\AvailabilityResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AvailabilityController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $availability = $request->user()
            ->availability()
            ->where('is_active', true)
            ->orderBy('day_of_week')
            ->orderBy('start_time')
            ->get();

        return response()->json([
            'data' => AvailabilityResource::collection($availability),
            'meta' => [
                'timezone' => $request->user()->timezone,
            ],
        ]);
    }

    public function store(SetAvailabilityRequest $request): JsonResponse
    {
        $user = $request->user();

        DB::transaction(function () use ($user, $request) {
            // Clear existing availability
            $user->availability()->delete();

            // Create new availability slots
            foreach ($request->availability as $slot) {
                $user->availability()->create([
                    'day_of_week' => $slot['day_of_week'],
                    'start_time' => $slot['start_time'],
                    'end_time' => $slot['end_time'],
                    'is_active' => true,
                ]);
            }
        });

        $availability = $user->availability()
            ->where('is_active', true)
            ->orderBy('day_of_week')
            ->get();

        $totalHours = $availability->sum(function ($slot) {
            $start = strtotime($slot->start_time);
            $end = strtotime($slot->end_time);
            return ($end - $start) / 3600;
        });

        return response()->json([
            'data' => AvailabilityResource::collection($availability),
            'meta' => [
                'timezone' => $user->timezone,
                'total_hours_per_week' => round($totalHours, 1),
            ],
        ]);
    }

    public function showUser(Request $request, string $username): JsonResponse
    {
        $user = User::where('username', $username)
            ->where('status', UserStatus::Active)
            ->firstOrFail();

        $availability = $user->availability()
            ->where('is_active', true)
            ->orderBy('day_of_week')
            ->orderBy('start_time')
            ->get();

        // Get booked slots if date/week specified
        $bookedSlots = [];
        if ($request->has('date') || $request->has('week_of')) {
            // TODO: Calculate booked slots based on confirmed sessions
        }

        $weeklySchedule = [];
        $days = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

        foreach ($availability->groupBy('day_of_week') as $dayOfWeek => $slots) {
            $weeklySchedule[] = [
                'day_of_week' => $dayOfWeek,
                'day_name' => $days[$dayOfWeek],
                'slots' => $slots->map(fn ($slot) => [
                    'start' => $slot->start_time,
                    'end' => $slot->end_time,
                    'available' => true,
                ])->values(),
            ];
        }

        return response()->json([
            'data' => [
                'timezone' => $user->timezone,
                'weekly_schedule' => $weeklySchedule,
                'booked_slots' => $bookedSlots,
            ],
        ]);
    }
}
