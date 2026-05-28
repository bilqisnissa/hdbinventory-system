<?php

namespace App\Http\Controllers;

use App\Models\StockOut;
use App\Models\Division;
use App\Models\Item;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ApprovalController extends Controller
{
    public function __construct()
    {
        // Hanya super-admin yang bisa akses halaman approval
        $this->middleware('role:super-admin');
    }

    public function index(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        $stockOuts = StockOut::with(['customer', 'creator', 'approver', 'items.item.division'])
            ->when(
                $request->search,
                fn($q) =>
                $q->where(
                    fn($q2) =>
                    $q2->where('reference_number', 'like', "%{$request->search}%")
                        ->orWhereHas(
                            'customer',
                            fn($q3) =>
                            $q3->where('name', 'like', "%{$request->search}%")
                        )
                )
            )
            ->when(
                $request->status,
                fn($q) =>
                $q->where('status', $request->status)
            )
            ->when(
                $request->division_id,
                fn($q) =>
                $q->whereHas(
                    'items.item',
                    fn($q2) =>
                    $q2->where('division_id', $request->division_id)
                )
            )
            ->when(
                $request->date_from,
                fn($q) =>
                $q->whereDate('date', '>=', $request->date_from)
            )
            ->when(
                $request->date_to,
                fn($q) =>
                $q->whereDate('date', '<=', $request->date_to)
            )
            ->orderByRaw("FIELD(status, 'pending', 'approved', 'rejected')")
            ->orderByDesc('created_at')
            ->paginate(20)->withQueryString();

        $pendingCount  = StockOut::where('status', 'pending')->count();
        $approvedToday = StockOut::where('status', 'approved')
            ->whereDate('approved_at', today())->count();
        $rejectedToday = StockOut::where('status', 'rejected')
            ->whereDate('approved_at', today())->count();
        $divisions = Division::all();

        return view('stock-out.approval', compact(
            'stockOuts',
            'pendingCount',
            'approvedToday',
            'rejectedToday',
            'divisions'
        ));
    }

    public function approve(Request $request, StockOut $stockOut)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        // Double check: hanya super-admin
        if (!$user->hasRole('super-admin')) {
            abort(403, 'Hanya Super Admin yang dapat melakukan approval.');
        }

        if (!$stockOut->isPending()) {
            return back()->withErrors(['msg' => 'Transaksi ini sudah diproses.']);
        }

        try {
            DB::transaction(function () use ($stockOut, $request) {
                foreach ($stockOut->items as $outItem) {
                    $item = Item::lockForUpdate()->findOrFail($outItem->item_id);

                    if ($item->stock < $outItem->quantity) {
                        throw new \Exception(
                            "Stok {$item->name} tidak mencukupi. Tersedia: {$item->stock} {$item->unit}"
                        );
                    }

                    $stockBefore = $item->stock;
                    $stockAfter  = $stockBefore - $outItem->quantity;

                    $item->update(['stock' => $stockAfter]);
                    $outItem->update([
                        'stock_before' => $stockBefore,
                        'stock_after'  => $stockAfter,
                    ]);
                }

                $stockOut->update([
                    'status'         => 'approved',
                    'approved_by'    => Auth::id(),
                    'approved_at'    => now(),
                    'approval_notes' => $request->notes,
                ]);
            });

            return redirect()->route('stock-out.approval')
                ->with('success', "Transaksi {$stockOut->reference_number} berhasil di-approve.");
        } catch (\Exception $e) {
            return back()->withErrors(['msg' => $e->getMessage()]);
        }
    }

    public function reject(Request $request, StockOut $stockOut)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        // Double check: hanya super-admin
        if (!$user->hasRole('super-admin')) {
            abort(403, 'Hanya Super Admin yang dapat melakukan penolakan.');
        }

        $request->validate(['notes' => 'required|string|min:5']);

        if (!$stockOut->isPending()) {
            return back()->withErrors(['msg' => 'Transaksi ini sudah diproses.']);
        }

        $stockOut->update([
            'status'         => 'rejected',
            'approved_by'    => Auth::id(),
            'approved_at'    => now(),
            'approval_notes' => $request->notes,
        ]);

        return redirect()->route('stock-out.approval')
            ->with('success', "Transaksi {$stockOut->reference_number} berhasil ditolak.");
    }
    public function rejectForm(StockOut $stockOut)
    {
        if (!$stockOut->isPending()) {
            return redirect()->route('stock-out.approval')
                ->withErrors(['msg' => 'Transaksi ini sudah diproses.']);
        }

        return view('stock-out.reject-form', compact('stockOut'));
    }

    public function approveViaEmail(Request $request, StockOut $stockOut)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (!$user->hasRole('super-admin')) {
            abort(403, 'Hanya Super Admin yang dapat melakukan approval.');
        }

        if (!$stockOut->isPending()) {
            return redirect()->route('stock-out.approval')
                ->with('info', "Transaksi {$stockOut->reference_number} sudah diproses sebelumnya. Status: " . ucfirst($stockOut->status));
        }

        try {
            DB::transaction(function () use ($stockOut) {
                foreach ($stockOut->items as $outItem) {
                    $item = Item::lockForUpdate()->findOrFail($outItem->item_id);

                    if ($item->stock < $outItem->quantity) {
                        throw new \Exception(
                            "Stok {$item->name} tidak mencukupi. Tersedia: {$item->stock} {$item->unit}"
                        );
                    }

                    $stockBefore = $item->stock;
                    $stockAfter  = $stockBefore - $outItem->quantity;

                    $item->update(['stock' => $stockAfter]);
                    $outItem->update([
                        'stock_before' => $stockBefore,
                        'stock_after'  => $stockAfter,
                    ]);
                }

                $stockOut->update([
                    'status'         => 'approved',
                    'approved_by'    => Auth::id(),
                    'approved_at'    => now(),
                    'approval_notes' => 'Approved via email link',
                ]);
            });

            return redirect()->route('stock-out.approval')
                ->with('success', "Transaksi {$stockOut->reference_number} berhasil di-approve via email.");
        } catch (\Exception $e) {
            return redirect()->route('stock-out.approval')
                ->withErrors(['msg' => $e->getMessage()]);
        }
    }
}
