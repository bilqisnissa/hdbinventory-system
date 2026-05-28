<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\StockIn;
use App\Models\StockOut;
use App\Exports\ReportExport;
use App\Services\WhatsAppService;
use App\Models\WhatsappSetting;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Maatwebsite\Excel\Facades\Excel;
use Barryvdh\DomPDF\Facade\Pdf;

class ReportController extends Controller
{
    public function __construct(private WhatsAppService $whatsAppService)
    {
        $this->middleware('permission:export-report')->only(['index', 'exportPdf', 'exportExcel']);
        $this->middleware('permission:send-whatsapp')->only(['sendWhatsApp']);
        // Hanya super-admin yang bisa akses settings WA
        $this->middleware('role:super-admin')->only(['whatsappSettings', 'updateWhatsappSettings']);
    }

    public function index()
    {
        return view('reports.index');
    }

    public function exportPdf(Request $request)
    {
        $request->validate([
            'type'      => 'required|in:stock,stock_in,stock_out',
            'date_from' => 'nullable|date',
            'date_to'   => 'nullable|date|after_or_equal:date_from',
        ]);

        $data = match ($request->type) {
            'stock'     => $this->getStockData(),
            'stock_in'  => $this->getStockInData($request->date_from, $request->date_to),
            'stock_out' => $this->getStockOutData($request->date_from, $request->date_to),
        };

        $pdf = Pdf::loadView("reports.pdf.{$request->type}", array_merge($data, [
            'date_from' => $request->date_from,
            'date_to'   => $request->date_to,
        ]))->setPaper('a4', 'landscape');

        $filename = "laporan-{$request->type}-" . now()->format('Ymd-His') . ".pdf";

        return $pdf->download($filename);
    }

    public function exportExcel(Request $request)
    {
        $request->validate([
            'type'      => 'required|in:all,stock,stock_in,stock_out',
            'date_from' => 'nullable|date',
            'date_to'   => 'nullable|date',
        ]);

        $filename = "laporan-" . now()->format('Ymd-His') . ".xlsx";

        return Excel::download(
            new ReportExport($request->date_from, $request->date_to, $request->type),
            $filename
        );
    }

    public function sendWhatsApp(Request $request)
    {
        $request->validate([
            'target_number' => 'nullable|string|max:20',
        ]);

        // Cek dulu apakah token sudah dikonfigurasi
        $token  = config('services.whatsapp.token');
        $number = $request->target_number
            ?? \App\Models\WhatsappSetting::get('wa_number')
            ?? config('services.whatsapp.number');

        if (!$token) {
            return back()->withErrors([
                'msg' => 'Token WhatsApp belum dikonfigurasi. Tambahkan WHATSAPP_TOKEN di file .env'
            ]);
        }

        if (!$number) {
            return back()->withErrors([
                'msg' => 'Nomor tujuan belum dikonfigurasi. Isi di Pengaturan WhatsApp atau masukkan nomor tujuan.'
            ]);
        }

        $success = $this->whatsAppService->sendDailyReport($request->target_number ?: null);

        return back()->with(
            $success ? 'success' : 'error',
            $success
                ? 'Laporan berhasil dikirim ke WhatsApp.'
                : 'Gagal mengirim laporan. Cek log di storage/logs/laravel.log untuk detail error.'
        );
    }

    public function whatsappSettings()
    {
        $settings = WhatsappSetting::pluck('value', 'key');
        return view('reports.whatsapp-settings', compact('settings'));
    }

    public function updateWhatsappSettings(Request $request)
    {
        $validated = $request->validate([
            'wa_number'           => 'required|string|max:20',
            'wa_schedule_time'    => 'required|date_format:H:i',
            'wa_schedule_enabled' => 'nullable|boolean',
            'wa_enabled'          => 'nullable|boolean',
        ]);

        WhatsappSetting::set('wa_number',           $validated['wa_number']);
        WhatsappSetting::set('wa_schedule_time',    $validated['wa_schedule_time']);
        WhatsappSetting::set('wa_schedule_enabled', $request->boolean('wa_schedule_enabled') ? '1' : '0');
        WhatsappSetting::set('wa_enabled',          $request->boolean('wa_enabled') ? '1' : '0');

        return back()->with('success', 'Pengaturan WhatsApp berhasil diperbarui.');
    }

    private function getStockData(): array
    {
        return [
            'items' => Item::with(['supplier', 'division'])
                ->orderBy('division_id')
                ->orderBy('name')
                ->get()
        ];
    }

    private function getStockInData(?string $from, ?string $to): array
    {
        return [
            'stockIns' => StockIn::with(['item', 'supplier', 'creator'])
                ->when($from, fn($q) => $q->whereDate('date', '>=', $from))
                ->when($to,   fn($q) => $q->whereDate('date', '<=', $to))
                ->orderByDesc('date')
                ->get()
        ];
    }

    private function getStockOutData(?string $from, ?string $to): array
    {
        return [
            'stockOuts' => StockOut::with(['customer', 'creator', 'approver', 'items.item'])
                ->when($from, fn($q) => $q->whereDate('date', '>=', $from))
                ->when($to,   fn($q) => $q->whereDate('date', '<=', $to))
                ->orderByDesc('date')
                ->get()
        ];
    }
}
