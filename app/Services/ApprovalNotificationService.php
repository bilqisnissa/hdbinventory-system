<?php

namespace App\Services;

use App\Models\StockOut;
use App\Models\User;
use App\Mail\StockOutApprovalMail;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ApprovalNotificationService
{
    public function sendApprovalNotification(StockOut $stockOut): void
    {
        // Load relasi yang dibutuhkan
        $stockOut->load(['customer', 'creator', 'items.item.division']);

        // Kirim ke semua Super Admin
        $superAdmins = User::role('super-admin')->get();

        foreach ($superAdmins as $admin) {
            if (!$admin->email) continue;

            try {
                Mail::to($admin->email)
                    ->send(new StockOutApprovalMail($stockOut));

                Log::info("Email approval terkirim ke {$admin->email} untuk {$stockOut->reference_number}");
            } catch (\Exception $e) {
                Log::error("Gagal kirim email ke {$admin->email}: " . $e->getMessage());
            }
        }
    }

    private function sendWebhookNotification(StockOut $stockOut): void
    {
        $webhookUrl = config('services.approval.webhook_url');
        if (!$webhookUrl) return;

        $payload = [
            'event'            => 'stock_out.pending_approval',
            'reference_number' => $stockOut->reference_number,
            'stock_out_id'     => $stockOut->id,
            'customer'         => $stockOut->customer->name,
            'created_by'       => $stockOut->creator->name,
            'date'             => $stockOut->date->format('d/m/Y'),
            'items'            => $stockOut->items->map(fn($i) => [
                'item'     => $i->item->name,
                'code'     => $i->item->code,
                'quantity' => $i->quantity,
                'unit'     => $i->item->unit,
            ])->toArray(),
            'approve_url' => route('stock-out.approve', $stockOut),
            'timestamp'   => now()->toISOString(),
        ];

        try {
            $secret    = config('services.approval.webhook_secret');
            $signature = hash_hmac('sha256', json_encode($payload), $secret);

            Http::withHeaders([
                'X-Webhook-Signature' => $signature,
            ])->timeout(10)->post($webhookUrl, $payload);
        } catch (\Exception $e) {
            Log::error("Webhook error: " . $e->getMessage());
        }
    }
}
