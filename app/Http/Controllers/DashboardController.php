<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\StockIn;
use App\Models\StockOut;
use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        // Antisipasi jika user tidak ter-autentikasi (opsional)
        if (!$user) {
            return redirect()->route('login');
        }

        $divisionId   = $user->division_id;
        $isSuperAdmin = $user->hasRole('super-admin');

        // 1. Statistik Utama (Total Jenis Barang, Total Stok)
        $query = Item::query();
        if (!$isSuperAdmin) {
            $query->where('division_id', $divisionId);
        }

        // Clone query utama agar pemanggilan count/sum tidak saling merusak pencarian
        $totalItems    = (clone $query)->count();
        $totalStock    = (clone $query)->sum('stock');
        $lowStockItems = (clone $query)->whereColumn('stock', '<=', 'minimum_stock')->count();

        // 2. Stok Masuk Bulan Ini
        $stockInThisMonth = StockIn::whereMonth('date', now()->month)
            ->whereYear('date', now()->year)
            ->when(!$isSuperAdmin, function ($q) use ($divisionId) {
                return $q->whereHas('item', fn($q2) => $q2->where('division_id', $divisionId));
            })
            ->sum('quantity');

        // 3. Stok Keluar Bulan Ini (Approved Only)
        $stockOutThisMonth = StockOut::where('status', 'approved')
            ->whereMonth('date', now()->month)
            ->whereYear('date', now()->year)
            ->when(!$isSuperAdmin, function ($q) use ($divisionId) {
                return $q->whereHas('items.item', fn($q2) => $q2->where('division_id', $divisionId));
            })
            ->count();

        // 4. Pending Approvals
        $pendingApprovals = StockOut::where('status', 'pending')->count();

        // 5. Chart Data: Pergerakan Stok 6 Bulan Terakhir
        $chartData = $this->getChartData($divisionId, $isSuperAdmin);

        // 6. Low Stock Items List (Maksimal 10)
        $lowStockList = Item::with(['supplier', 'division'])
            ->whereColumn('stock', '<=', 'minimum_stock')
            ->when(!$isSuperAdmin, function ($q) use ($divisionId) {
                return $q->where('division_id', $divisionId);
            })
            ->limit(10)
            ->get();

        // 7. CHART BARU: 50 Barang Paling Sering Keluar (Top Outbound)
        $topItems = DB::table('stock_out_items')
            // 1. Hubungkan ke tabel items untuk mengambil nama barangnya
            ->join('items', 'stock_out_items.item_id', '=', 'items.id')
            // 2. Hubungkan ke tabel stock_outs untuk memfilter status transaksi yang 'approved'
            ->join('stock_outs', 'stock_out_items.stock_out_id', '=', 'stock_outs.id')
            ->where('stock_outs.status', 'approved')
            // 3. Ambil nama barang dan HITUNG TOTAL kuantitas keluar
            // (Jika error kolom tidak ketemu, ganti 'stock_out_items.quantity' menjadi 'stock_out_items.qty')
            ->select('items.name', DB::raw('SUM(stock_out_items.quantity) as total_qty'))
            // 4. Filter divisi jika user yang login bukan super-admin
            ->when(!$isSuperAdmin, function ($q) use ($divisionId) {
                return $q->where('items.division_id', $divisionId);
            })
            ->groupBy('items.id', 'items.name')
            ->orderByDesc('total_qty')
            ->limit(50)
            ->get();

        $topItemsChart = [
            'labels' => $topItems->pluck('name')->toArray(),
            'data'   => $topItems->pluck('total_qty')->map(fn($val) => (int)$val)->toArray(),
        ];

        // Gabungkan semua variabel ke satu return view tujuan (sesuaikan nama file blade kamu di sini)
        return view('dashboard.index', compact(
            'totalItems',
            'totalStock',
            'lowStockItems',
            'stockInThisMonth',
            'stockOutThisMonth',
            'pendingApprovals',
            'chartData',
            'lowStockList',
            'topItemsChart'
        ));
    }

    private function getChartData(int $divisionId, bool $isSuperAdmin): array
    {
        $months = collect(range(5, 0))->map(function ($i) {
            return now()->subMonths($i);
        });

        $stockInData  = [];
        $stockOutData = [];
        $labels       = [];

        foreach ($months as $month) {
            $labels[] = $month->format('M Y');

            $inQuery = StockIn::whereMonth('date', $month->month)
                ->whereYear('date', $month->year);
            if (!$isSuperAdmin) {
                $inQuery->whereHas('item', fn($q) => $q->where('division_id', $divisionId));
            }
            $stockInData[] = $inQuery->sum('quantity');

            $outQuery = StockOut::where('status', 'approved')
                ->whereMonth('date', $month->month)
                ->whereYear('date', $month->year);
            if (!$isSuperAdmin) {
                $outQuery->whereHas('items.item', fn($q) => $q->where('division_id', $divisionId));
            }
            $stockOutData[] = $outQuery->withCount('items')->get()->sum('items_count');
        }

        return compact('labels', 'stockInData', 'stockOutData');
    }
}
