<?php
namespace App\Console\Commands;

use App\Models\StockOut;
use App\Services\WhatsAppService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class CheckRentalReturns extends Command
{
    protected $signature   = 'inventory:check-rental-returns';
    protected $description = 'Cek barang rental yang belum dikembalikan';

    public function __construct(private WhatsAppService $whatsAppService)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        // Ambil semua rental yang belum dikembalikan
        $overdueRentals = StockOut::with(['customer', 'items.item', 'creator'])
            ->where('status', 'approved')
            ->where('usage_type', 'rental')
            ->where('is_returned', false)
            ->where(function ($q) {
                $q->where(function ($q2) {
                    // Sudah lewat tanggal kembali
                    $q2->whereNotNull('rental_return_date')
                       ->where('rental_return_date', '<', today());
                })->orWhere(function ($q2) {
                    // Sudah lebih dari 3 hari sejak dikeluarkan
                    $q2->whereNull('rental_return_date')
                       ->where('approved_at', '<=', now()->subDays(3));
                });
            })
            ->get();

        if ($overdueRentals->isEmpty()) {
            $this->info('Tidak ada rental yang overdue.');
            return 0;
        }

        $this->info("Ditemukan {$overdueRentals->count()} rental belum dikembalikan.");

        // Kirim notifikasi WA
        $message = $this->buildRentalAlertMessage($overdueRentals);

        $numbersRaw = \App\Models\WhatsappSetting::get('wa_number', '');
        $numbers    = array_filter(array_map('trim', explode(',', (string) $numbersRaw)));

        foreach ($numbers as $number) {
            $number = preg_replace('/[^0-9]/', '', $number);
            $this->whatsAppService->sendMessage($number, $message);
            sleep(2);
        }

        Log::info("Rental alert terkirim untuk {$overdueRentals->count()} item.");

        return 0;
    }

    private function buildRentalAlertMessage($rentals): string
    {
        $report  = "⚠️ *ALERT: BARANG RENTAL BELUM DIKEMBALIKAN*\n";
        $report .= "📅 " . now()->format('d F Y, H:i') . "\n";
        $report .= str_repeat("─", 32) . "\n\n";
        $report .= "Total: {$rentals->count()} transaksi belum kembali\n\n";

        foreach ($rentals as $rental) {
            $daysSince = $rental->approved_at->diffInDays(now());
            $report   .= "🔴 *{$rental->reference_number}*\n";
            $report   .= "   Penyewa  : " . ($rental->renter_name ?? $rental->customer->name) . "\n";
            $report   .= "   Tgl Keluar: {$rental->date->format('d/m/Y')}\n";

            if ($rental->rental_return_date) {
                $report .= "   Tgl Kembali: {$rental->rental_return_date->format('d/m/Y')}\n";
                $daysOverdue = $rental->rental_return_date->diffInDays(now());
                $report .= "   Terlambat: {$daysOverdue} hari\n";
            } else {
                $report .= "   Sudah    : {$daysSince} hari belum kembali\n";
            }

            $report .= "   Barang   :\n";
            foreach ($rental->items as $outItem) {
                $report .= "   • {$outItem->item->name} × {$outItem->quantity} {$outItem->item->unit}\n";
            }
            $report .= "\n";
        }

        $report .= str_repeat("─", 32) . "\n";
        $report .= "_Inventory System — " . now()->format('d/m/Y H:i') . "_";

        return $report;
    }
}