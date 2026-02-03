<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\TransactionResource;
use App\Http\Resources\WalletResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WalletController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $wallet = $request->user()->wallet;

        // Calculate pending earnings from held escrows
        $pendingEarnings = $request->user()->wallet
            ->escrowsAsPayee()
            ->whereIn('status', ['pending', 'held'])
            ->sum('amount');

        return response()->json([
            'data' => [
                'id' => $wallet->id,
                'type' => 'wallet',
                'attributes' => [
                    'available_balance' => (float) $wallet->available_balance,
                    'escrowed_balance' => (float) $wallet->escrowed_balance,
                    'total_balance' => $wallet->total_balance,
                    'lifetime_earned' => (float) $wallet->lifetime_earned,
                    'lifetime_spent' => (float) $wallet->lifetime_spent,
                    'pending_earnings' => (float) $pendingEarnings,
                ],
            ],
            'meta' => [
                'credit_value' => '1 credit = 1 hour of instruction',
            ],
        ]);
    }

    public function transactions(Request $request): JsonResponse
    {
        $wallet = $request->user()->wallet;

        $query = $wallet->transactions()->orderByDesc('created_at');

        if ($request->has('type')) {
            $query->where('type', $request->type);
        }

        if ($request->has('from_date')) {
            $query->where('created_at', '>=', $request->from_date);
        }

        if ($request->has('to_date')) {
            $query->where('created_at', '<=', $request->to_date);
        }

        $transactions = $query->paginate($request->integer('per_page', 20));

        // Calculate period summary
        $periodQuery = $wallet->transactions();
        if ($request->has('from_date')) {
            $periodQuery->where('created_at', '>=', $request->from_date);
        }
        if ($request->has('to_date')) {
            $periodQuery->where('created_at', '<=', $request->to_date);
        }

        $earned = (clone $periodQuery)->where('amount', '>', 0)->sum('amount');
        $spent = abs((clone $periodQuery)->where('amount', '<', 0)->sum('amount'));

        return response()->json([
            'data' => TransactionResource::collection($transactions),
            'meta' => [
                'pagination' => [
                    'current_page' => $transactions->currentPage(),
                    'per_page' => $transactions->perPage(),
                    'total_pages' => $transactions->lastPage(),
                    'total_count' => $transactions->total(),
                    'has_next' => $transactions->hasMorePages(),
                    'has_prev' => $transactions->currentPage() > 1,
                ],
                'summary' => [
                    'period' => [
                        'from' => $request->from_date,
                        'to' => $request->to_date,
                    ],
                    'total_earned' => (float) $earned,
                    'total_spent' => (float) $spent,
                    'net_change' => (float) ($earned - $spent),
                ],
            ],
        ]);
    }

    public function transactionDetail(Request $request, string $id): JsonResponse
    {
        $wallet = $request->user()->wallet;
        $transaction = $wallet->transactions()->findOrFail($id);

        return response()->json([
            'data' => new TransactionResource($transaction),
        ]);
    }
}
