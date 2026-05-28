<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\StockIn;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class StockInController extends BaseController
{
    public function __construct()
    {
        $this->middleware('permission:create-stock-in')->only(['create', 'store']);
        $this->middleware('permission:view-stock-in')->only(['index', 'show']);
    }

    public function index(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();

        $isSuperAdmin = $user->hasRole('super-admin');

        $stockIns = StockIn::with(['item.division', 'supplier', 'creator'])
            ->when(
                !$isSuperAdmin,
                fn($q) =>
                $q->whereHas(
                    'item',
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
                            'item',
                            fn($q3) =>
                            $q3->where('name', 'like', "%{$request->search}%")
                        )
                )
            )
            ->when($request->date_from, fn($q) => $q->whereDate('date', '>=', $request->date_from))
            ->when($request->date_to, fn($q) => $q->whereDate('date', '<=', $request->date_to))
            ->orderByDesc('date')
            ->paginate(20)->withQueryString();

        return view('stock-in.index', compact('stockIns'));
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
            ->orderBy('name')
            ->get();

        $suppliers = Supplier::where('is_active', true)->orderBy('name')->get();

        return view('stock-in.create', compact('items', 'suppliers'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'item_id'        => 'required|exists:items,id',
            'supplier_id'    => 'nullable|exists:suppliers,id',
            'quantity'       => 'required|integer|min:1',
            'date'           => 'required|date',
            'notes'          => 'nullable|string',
            'item_condition' => 'required|in:new,used,cannibal',
        ]);

        DB::transaction(function () use ($validated) {
            $item        = Item::lockForUpdate()->findOrFail($validated['item_id']);
            $stockBefore = $item->stock;
            $stockAfter  = $stockBefore + $validated['quantity'];

            $item->update(['stock' => $stockAfter]);

            StockIn::create([
                ...$validated,
                'reference_number' => StockIn::generateReferenceNumber(),
                'created_by'       => Auth::id(),
                'stock_before'     => $stockBefore,
                'stock_after'      => $stockAfter,
                // hapus image
            ]);
        });

        return redirect()->route('stock-in.index')
            ->with('success', 'Stok masuk berhasil dicatat.');
    }
}
