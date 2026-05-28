<?php
namespace App\Services;

use App\Models\WhatsappSetting;
use App\Models\Item;
use App\Models\StockIn;
use App\Models\StockOut;
use App\Models\Division;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppService
{
    public function sendDailyReport(?string $targetNumber = null): bool
    {
        $isEnabled = WhatsappSetting::get('wa_enabled', '1');
        if (!$isEnabled) {
            Log::info('WhatsApp reporting disabled.');
            return false;
        }

        $numbersRaw = $targetNumber ?? WhatsappSetting::get('wa_number', '');

        if (empty($numbersRaw)) {
            Log::warning('WhatsApp: Nomor tujuan tidak dikonfigurasi.');
            return false;
        }

        $numbers = array_filter(array_map('trim', explode(',', (string) $numbersRaw)));

        if (empty($numbers)) {
            Log::warning('WhatsApp: Tidak ada nomor tujuan valid.');
            return false;
        }

        $scheduleTime = WhatsappSetting::get('wa_schedule_time', '17:00');
        $currentTime  = now()->format('H:i');
        $isScheduled  = ($currentTime === $scheduleTime);

        $allSuccess = true;
        $divisions  = Division::all();

        foreach ($divisions as $division) {
            // Cek apakah ada aktivitas di divisi ini hari ini
            $hasActivity = $this->divisionHasActivityToday($division);

            // Jika bukan jam terjadwal, hanya kirim jika ada aktivitas
            if (!$isScheduled && !$hasActivity) {
                Log::info("Divisi {$division->name}: tidak ada aktivitas, skip.");
                continue;
            }

            // Jika jam terjadwal, kirim semua divisi meskipun tidak ada aktivitas
            $message = $this->buildDivisionReport($division);

            foreach ($numbers as $number) {
                $number = preg_replace('/[^0-9]/', '', $number);
                if (str_starts_with($number, '08')) {
                    $number = '62' . substr($number, 1);
                }

                $success = $this->sendMessage($number, $message);

                if (!$success) {
                    Log::error("Gagal kirim laporan {$division->name} ke {$number}");
                    $allSuccess = false;
                } else {
                    Log::info("Laporan {$division->name} terkirim ke {$number}");
                }

                sleep(2);
            }

            sleep(3);
        }

        return $allSuccess;
    }

    // Cek apakah divisi punya aktivitas masuk/keluar hari ini
    private function divisionHasActivityToday(Division $division): bool
    {
        $hasStockIn = StockIn::whereHas('item', fn($q) =>
            $q->where('division_id', $division->id)
        )->whereDate('date', today())->exists();

        $hasStockOut = StockOut::where('status', 'approved')
            ->whereHas('items.item', fn($q) =>
                $q->where('division_id', $division->id)
            )->whereDate('date', today())->exists();

        return $hasStockIn || $hasStockOut;
    }

    private function buildDivisionReport(Division $division): string
    {
        $today = now();

        $stockInsToday = StockIn::with(['item', 'supplier', 'creator'])
            ->whereHas('item', fn($q) => $q->where('division_id', $division->id))
            ->whereDate('date', $today)
            ->get();

        $stockOutsToday = StockOut::with(['customer', 'items.item', 'creator'])
            ->where('status', 'approved')
            ->whereDate('date', $today)
            ->whereHas('items.item', fn($q) => $q->where('division_id', $division->id))
            ->get();

        $pendingCount = StockOut::where('status', 'pending')
            ->whereHas('items.item', fn($q) => $q->where('division_id', $division->id))
            ->count();

        // ── Header ──────────────────────────────────
        $report  = "📦 *LAPORAN HARIAN - {$division->name}*\n";
        $report .= "📅 {$today->format('d F Y, H:i')}\n";
        $report .= str_repeat("─", 32) . "\n\n";

        // ── Stok Masuk ───────────────────────────────
        $report .= "📥 *BARANG MASUK HARI INI*\n";
        if ($stockInsToday->isNotEmpty()) {
            $totalMasuk = $stockInsToday->sum('quantity');
            $report .= "Total: {$stockInsToday->count()} transaksi ({$totalMasuk} unit)\n\n";
            foreach ($stockInsToday as $stockIn) {
                $report .= "🔹 *{$stockIn->item->name}*\n";
                $report .= "   Kode     : {$stockIn->item->code}\n";
                $report .= "   Jumlah   : +{$stockIn->quantity} {$stockIn->item->unit}\n";
                $report .= "   Stok kini: {$stockIn->stock_after} {$stockIn->item->unit}\n";
                $report .= "   Supplier : " . ($stockIn->supplier?->name ?? '-') . "\n";
                $report .= "   Oleh     : {$stockIn->creator->name}\n";
                $report .= "   Ref      : {$stockIn->reference_number}\n\n";
            }
        } else {
            $report .= "   Tidak ada barang masuk hari ini\n\n";
        }

        // ── Stok Keluar ──────────────────────────────
        $report .= str_repeat("─", 32) . "\n";
        $report .= "📤 *BARANG KELUAR HARI INI*\n";
        if ($stockOutsToday->isNotEmpty()) {
            $report .= "Total: {$stockOutsToday->count()} transaksi\n\n";
            foreach ($stockOutsToday as $stockOut) {
                $report .= "🔸 *{$stockOut->reference_number}*\n";
                $report .= "   Customer : {$stockOut->customer->name}\n";
                if ($stockOut->customer->department) {
                    $report .= "   Dept     : {$stockOut->customer->department}\n";
                }
                $report .= "   Oleh     : {$stockOut->creator->name}\n";
                $report .= "   Barang   :\n";
                foreach ($stockOut->items as $outItem) {
                    if ($outItem->item->division_id === $division->id) {
                        $report .= "   • {$outItem->item->name}\n";
                        $report .= "     Keluar : {$outItem->quantity} {$outItem->item->unit}\n";
                        $report .= "     Sisa   : {$outItem->item->stock} {$outItem->item->unit}\n";
                    }
                }
                $report .= "\n";
            }
        } else {
            $report .= "   Tidak ada barang keluar hari ini\n\n";
        }

        // ── Pending ──────────────────────────────────
        if ($pendingCount > 0) {
            $report .= str_repeat("─", 32) . "\n";
            $report .= "⏳ *MENUNGGU APPROVAL: {$pendingCount} transaksi*\n";
            $report .= "   Segera hubungi Super Admin\n\n";
        }

        // ── Footer ───────────────────────────────────
        $report .= str_repeat("─", 32) . "\n";
        $report .= "_Inventory System — {$today->format('d/m/Y H:i')}_";

        return $report;
    }

    public function sendMessage(string $number, string $message): bool
    {
        $token  = config('services.whatsapp.token');
        $apiUrl = config('services.whatsapp.api_url') ?: 'https://api.fonnte.com/send';

        if (!$token) {
            Log::warning('WhatsApp: Token tidak dikonfigurasi.');
            return false;
        }

        $number = preg_replace('/[^0-9]/', '', $number);
        if (str_starts_with($number, '08')) {
            $number = '62' . substr($number, 1);
        }

        try {
            $response = Http::withHeaders([
                'Authorization' => $token,
            ])->timeout(15)->post((string) $apiUrl, [
                'target'  => $number,
                'message' => $message,
            ]);

            $body = $response->json();
            Log::info("WhatsApp response ke {$number}: " . json_encode($body));

            if (isset($body['status']) && $body['status'] === false) {
                Log::error("WhatsApp error ke {$number}: " . ($body['reason'] ?? 'Unknown'));
                return false;
            }

            return $response->successful();

        } catch (\Exception $e) {
            Log::error("WhatsApp exception ke {$number}: " . $e->getMessage());
            return false;
        }
    }
}