@extends('layouts.app')
@section('page-title', 'Tambah Stok Masuk')

@extends('layouts.app')
@section('page-title', 'Tambah Stok Masuk')

@section('content')
    <div class="max-w-2xl">
        <div class="bg-white rounded-xl border border-gray-100 shadow-sm">
            <div class="p-6 border-b">
                <h2 class="text-lg font-semibold text-gray-800">Form Stok Masuk</h2>
                <p class="text-sm text-gray-500 mt-1">Stok barang akan langsung bertambah setelah disimpan.</p>
            </div>

            <form action="{{ route('stock-in.store') }}" method="POST" class="p-6 space-y-5">
                @csrf

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">
                        Barang <span class="text-red-500">*</span>
                    </label>
                    <select name="item_id" required
                        class="w-full border border-gray-200 rounded-lg px-3 py-2.5 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none bg-white @error('item_id') border-red-400 @enderror">
                        <option value="">-- Pilih Barang --</option>
                        @foreach ($items as $item)
                            <option value="{{ $item->id }}" {{ old('item_id') == $item->id ? 'selected' : '' }}>
                                {{ $item->code }} — {{ $item->name }}
                                (Stok: {{ $item->stock }} {{ $item->unit }})
                            </option>
                        @endforeach
                    </select>
                    @error('item_id')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">Supplier</label>
                    <select name="supplier_id"
                        class="w-full border border-gray-200 rounded-lg px-3 py-2.5 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none bg-white">
                        <option value="">-- Tanpa Supplier --</option>
                        @foreach ($suppliers as $supplier)
                            <option value="{{ $supplier->id }}" {{ old('supplier_id') == $supplier->id ? 'selected' : '' }}>
                                {{ $supplier->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Kondisi Barang --}}
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">
                        Kondisi Barang <span class="text-red-500">*</span>
                    </label>
                    <select name="item_condition" required
                        class="w-full border border-gray-200 rounded-lg px-3 py-2.5 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none bg-white">
                        <option value="new">🟢 New — Barang Baru</option>
                        <option value="used">🟡 Used — Barang Bekas</option>
                        <option value="cannibal">🔴 Cannibal — Barang Pinjaman</option>
                    </select>
                    <p class="text-xs text-gray-400 mt-1">
                        Cannibal = barang yang diambil dari unit lain
                    </p>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">
                            Jumlah Masuk <span class="text-red-500">*</span>
                        </label>
                        <input type="number" name="quantity" value="{{ old('quantity', 1) }}" min="1" required
                            class="w-full border border-gray-200 rounded-lg px-3 py-2.5 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none @error('quantity') border-red-400 @enderror">
                        @error('quantity')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">
                            Tanggal Masuk <span class="text-red-500">*</span>
                        </label>
                        <input type="date" name="date" value="{{ old('date', date('Y-m-d')) }}" required
                            class="w-full border border-gray-200 rounded-lg px-3 py-2.5 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none @error('date') border-red-400 @enderror">
                        @error('date')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">Keterangan</label>
                    <textarea name="notes" rows="3" placeholder="Keterangan tambahan (opsional)..."
                        class="w-full border border-gray-200 rounded-lg px-3 py-2.5 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none resize-none">{{ old('notes') }}</textarea>
                </div>

                <div class="flex justify-end gap-3 pt-2 border-t">
                    <a href="{{ route('stock-in.index') }}"
                        class="px-5 py-2 border border-gray-200 rounded-lg text-sm hover:bg-gray-50">
                        Batal
                    </a>
                    <button type="submit"
                        class="px-6 py-2 bg-green-600 text-white rounded-lg text-sm font-medium hover:bg-green-700 flex items-center gap-2">
                        <i class="fas fa-save"></i> Simpan Stok Masuk
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
