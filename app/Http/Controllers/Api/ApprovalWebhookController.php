<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\StockOut;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ApprovalWebhookController extends Controller
{
    public function handle(Request $request): JsonResponse
    {
        // Verifikasi signature
        $secret    = config('services.approval.webhook_secret');
        $signature = $request->header('X-Webhook-Signature');
        $expected  = hash_hmac('sha256', $request->getContent(), $secret);

        if (!hash_equals($expected, $signature ?? '')) {
            Log::warning('Invalid webhook signature from: ' . $request->ip());
            return response()->json(['error' => 'Invalid signature'], 401);
        }

        $validated = $request->validate([
            'event'            => 'required|in:approve,reject',
            'reference_number' => 'required|string',
            'approved_by_name' => 'required|string',
            'notes'            => 'nullable|string',
        ]);

        $stockOut = StockOut::where('reference_number', $validated['reference_number'])->first();

        if (!$stockOut) {
            return response()->json(['error' => 'StockOut not found'], 404);
        }

        if (!$stockOut->isPending()) {
            return response()->json(['error' => 'StockOut already processed', 'status' => $stockOut->status], 409);
        }

        try {
            DB::transaction(function () use ($stockOut, $validated) {
                if ($validated['event'] === 'approve') {
                    // Kurangi stok setiap item
                    foreach ($stockOut->items as $outItem) {
                        $item = \App\Models\Item::lockForUpdate()->findOrFail($outItem->item_id);

                        if ($item->stock < $outItem->quantity) {
                            throw new \Exception("Insufficient stock for {$item->name}");
                        }

                        $before = $item->stock;
                        $after  = $before - $outItem->quantity;
                        $item->update(['stock' => $after]);
                        $outItem->update(['stock_before' => $before, 'stock_after' => $after]);
                    }

                    $stockOut->update([
                        'status'         => 'approved',
                        'approved_at'    => now(),
                        'approval_notes' => "Approved via webhook by: " . $validated['approved_by_name'],
                    ]);
                } else {
                    $stockOut->update([
                        'status'         => 'rejected',
                        'approved_at'    => now(),
                        'approval_notes' => $validated['notes'] ?? "Rejected via webhook by: " . $validated['approved_by_name'],
                    ]);
                }
            });

            return response()->json([
                'success'   => true,
                'message'   => "StockOut {$validated['event']}d successfully",
                'reference' => $stockOut->reference_number,
            ]);
        } catch (\Exception $e) {
            Log::error("Webhook approval error: " . $e->getMessage());
            return response()->json(['error' => $e->getMessage()], 422);
        }
    }
}