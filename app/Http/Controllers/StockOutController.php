<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\StockOut;
use App\Models\StockOutItem;
use App\Models\Customer;
use App\Models\User;
use App\Services\ApprovalNotificationService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class StockOutController extends Controller
{
    public function __construct(
        private ApprovalNotificationService $approvalService
    ) {
        $this->middleware('permission:create-stock-out')->only(['create', 'store']);
        $this->middleware('permission:view-stock-out')->only(['index', 'show']);
        $this->middleware('permission:approve-stock-out')->only(['approve', 'reject']);
    }

    public function index(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();

        $isSuperAdmin = $user->hasRole('super-admin');

        $stockOuts = StockOut::with(['customer', 'creator', 'approver', 'items.item'])
            ->when(
                !$isSuperAdmin,
                fn($q) =>
                $q->whereHas(
                    'items.item',
                    fn($q2) =>
                    $q2->where('division_id', $user->division_id)
                )
            )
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
                $request->customer_id,
                fn($q) =>
                $q->where('customer_id', $request->customer_id)
            )
            ->when(
                $request->status,
                fn($q) =>
                $q->where('status', $request->status)
            )
            ->when($request->date_from, fn($q) => $q->whereDate('date', '>=', $request->date_from))
            ->when($request->date_to, fn($q) => $q->whereDate('date', '<=', $request->date_to))
            ->orderByDesc('created_at')
            ->paginate(20)->withQueryString();

        $customers = Customer::where('is_active', true)->orderBy('name')->get();

        return view('stock-out.index', compact('stockOuts', 'customers'));
    }

    public function create()
    {
        /** @var User $user */
        $user = Auth::user();

        $isSuperAdmin = $user->hasRole('super-admin');

        $items = Item::with('division')
            ->when(
                !$isSuperAdmin,
                fn($q) =>
                $q->where('division_id', $user->division_id)
            )
            ->where('is_active', true)
            ->where('stock', '>', 0)
            ->orderBy('name')
            ->get();

        $customers = Customer::where('is_active', true)->orderBy('name')->get();

        return view('stock-out.create', compact('items', 'customers'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'customer_id'        => 'required|exists:customers,id',
            'date'               => 'required|date',
            'notes'              => 'nullable|string',
            'usage_type'         => 'required|in:sell,rental',
            'renter_name'        => 'required_if:usage_type,rental|nullable|string|max:255',
            'rental_return_date' => 'nullable|date|after:today',
            'items'              => 'required|array|min:1',
            'items.*.item_id'    => 'required|exists:items,id',
            'items.*.quantity'   => 'required|integer|min:1',
        ]);

        foreach ($validated['items'] as $itemData) {
            $item = Item::find($itemData['item_id']);
            if ($item->stock < $itemData['quantity']) {
                return back()->withErrors([
                    'items' => "Stok {$item->name} tidak mencukupi. Tersedia: {$item->stock}"
                ])->withInput();
            }
        }

        DB::transaction(function () use ($validated) {
            $stockOut = StockOut::create([
                'reference_number'   => StockOut::generateReferenceNumber(),
                'customer_id'        => $validated['customer_id'],
                'created_by'         => Auth::id(),
                'status'             => 'pending',
                'date'               => $validated['date'],
                'notes'              => $validated['notes'] ?? null,
                'usage_type'         => $validated['usage_type'],
                'renter_name'        => $validated['renter_name'] ?? null,
                'rental_return_date' => $validated['rental_return_date'] ?? null,
            ]);

            foreach ($validated['items'] as $itemData) {
                StockOutItem::create([
                    'stock_out_id' => $stockOut->id,
                    'item_id'      => $itemData['item_id'],
                    'quantity'     => $itemData['quantity'],
                ]);
            }

            $this->approvalService->sendApprovalNotification($stockOut);
        });

        return redirect()->route('stock-out.index')
            ->with('success', 'Permintaan stok keluar berhasil dibuat dan menunggu approval.');
    }

    public function approve(Request $request, StockOut $stockOut)
    {
        if (!$stockOut->isPending()) {
            return back()->withErrors(['msg' => 'Transaksi ini sudah diproses.']);
        }

        DB::transaction(function () use ($stockOut, $request) {
            foreach ($stockOut->items as $outItem) {
                $item = Item::lockForUpdate()->findOrFail($outItem->item_id);

                if ($item->stock < $outItem->quantity) {
                    throw new \Exception("Stok {$item->name} tidak mencukupi saat approve.");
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

        return redirect()->route('stock-out.index')
            ->with('success', 'Transaksi berhasil di-approve dan stok telah berkurang.');
    }

    public function reject(Request $request, StockOut $stockOut)
    {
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

        return redirect()->route('stock-out.index')
            ->with('success', 'Transaksi berhasil ditolak.');
    }

    public function markReturned(StockOut $stockOut)
    {
        if ($stockOut->usage_type !== 'rental') {
            return back()->withErrors(['msg' => 'Transaksi ini bukan rental.']);
        }

        if ($stockOut->is_returned) {
            return back()->withErrors(['msg' => 'Barang sudah dikembalikan.']);
        }

        $stockOut->update([
            'is_returned' => true,
            'returned_at' => now(),
        ]);

        return back()->with('success', "Barang rental {$stockOut->reference_number} berhasil ditandai sebagai dikembalikan.");
    }
}
