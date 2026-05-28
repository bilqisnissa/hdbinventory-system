<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\Division;
use App\Models\Supplier;
use App\Imports\ItemsImport;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Routing\Controller as BaseController;
use App\Models\ItemImage;

class ItemController extends BaseController
{
    public function __construct()
    {
        $this->middleware('permission:crud-items')->except(['index', 'show']);
        $this->middleware('permission:import-excel')->only(['importForm', 'import']);
    }

    public function index(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        $query = Item::with(['supplier', 'division'])
            ->when(
                !$user->hasRole('super-admin'),
                fn($q) =>
                $q->where('division_id', $user->division_id)
            )
            ->when(
                $request->search,
                fn($q) =>
                $q->where(
                    fn($q2) =>
                    $q2->where('name', 'like', "%{$request->search}%")
                        ->orWhere('code', 'like', "%{$request->search}%")
                )
            )
            ->when(
                $request->division_id,
                fn($q) =>
                $q->where('division_id', $request->division_id)
            )
            ->when(
                $request->low_stock,
                fn($q) =>
                $q->whereColumn('stock', '<=', 'minimum_stock')
            )
            ->orderBy('name');

        $items = $query->with(['supplier', 'division', 'images'])->paginate(20)->withQueryString();
        $divisions = Division::all();
        $suppliers = Supplier::where('is_active', true)->get();

        return view('items.index', compact('items', 'divisions', 'suppliers'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'code'          => 'required|string|max:50|unique:items',
            'name'          => 'required|string|max:255',
            'unit'          => 'required|string|max:20',
            'stock'         => 'required|integer|min:0',
            'minimum_stock' => 'required|integer|min:0',
            'price'         => 'nullable|numeric|min:0',
            'supplier_id'   => 'nullable|exists:suppliers,id',
            'division_id'   => 'required|exists:divisions,id',
            'location'      => 'nullable|string|max:100',
            'description'   => 'nullable|string',
            'images'        => 'nullable|array|max:5',
            'images.*'      => 'image|mimes:jpg,jpeg,png,webp|max:1024',
        ]);

        $item = Item::create($validated);

        // Upload multiple images
        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $index => $image) {
                $path = $image->store('items', 'public');
                ItemImage::create([
                    'item_id'    => $item->id,
                    'image_path' => $path,
                    'order'      => $index,
                    'is_primary' => $index === 0, // foto pertama jadi primary
                ]);
            }
        }

        return redirect()->route('items.index')
            ->with('success', 'Barang berhasil ditambahkan.');
    }

    public function update(Request $request, Item $item)
    {
        $validated = $request->validate([
            'code'          => 'required|string|max:50|unique:items,code,' . $item->id,
            'name'          => 'required|string|max:255',
            'unit'          => 'required|string|max:20',
            'minimum_stock' => 'required|integer|min:0',
            'price'         => 'nullable|numeric|min:0',
            'supplier_id'   => 'nullable|exists:suppliers,id',
            'division_id'   => 'required|exists:divisions,id',
            'location'      => 'nullable|string|max:100',
            'description'   => 'nullable|string',
            'images'        => 'nullable|array|max:5',
            'images.*'      => 'image|mimes:jpg,jpeg,png,webp|max:1024',
            'delete_images' => 'nullable|array',
            'delete_images.*' => 'exists:item_images,id',
        ]);

        $item->update($validated);

        // Hapus foto yang dipilih untuk dihapus
        if ($request->has('delete_images')) {
            foreach ($request->delete_images as $imageId) {
                $image = ItemImage::find($imageId);
                if ($image && $image->item_id === $item->id) {
                    Storage::disk('public')->delete($image->image_path);
                    $image->delete();
                }
            }
        }

        // Upload foto baru
        if ($request->hasFile('images')) {
            $lastOrder = $item->images()->max('order') ?? -1;

            foreach ($request->file('images') as $index => $image) {
                $path = $image->store('items', 'public');
                ItemImage::create([
                    'item_id'    => $item->id,
                    'image_path' => $path,
                    'order'      => $lastOrder + $index + 1,
                    'is_primary' => $item->images()->count() === 0 && $index === 0,
                ]);
            }

            // Set primary jika belum ada
            if (!$item->images()->where('is_primary', true)->exists()) {
                $item->images()->first()?->update(['is_primary' => true]);
            }
        }

        return redirect()->route('items.index')
            ->with('success', 'Barang berhasil diperbarui.');
    }

    public function destroy(Item $item)
    {
        // Hapus semua foto
        foreach ($item->images as $image) {
            Storage::disk('public')->delete($image->image_path);
        }

        // Hapus foto lama (kolom image)
        if ($item->image) {
            Storage::disk('public')->delete($item->image);
        }

        $item->delete();

        return redirect()->route('items.index')
            ->with('success', 'Barang berhasil dihapus.');
    }

    public function importForm()
    {
        return view('items.import');
    }

    public function import(Request $request)
    {
        $request->validate(['file' => 'required|mimes:xlsx,xls,csv|max:5120']);

        try {
            Excel::import(new ItemsImport, $request->file('file'));
            return redirect()->route('items.index')
                ->with('success', 'Data berhasil diimport.');
        } catch (\Exception $e) {
            return back()->withErrors(['file' => 'Gagal import: ' . $e->getMessage()]);
        }
    }
}
