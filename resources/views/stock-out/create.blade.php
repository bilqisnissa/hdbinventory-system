@extends('layouts.app')
@section('page-title', 'Buat Permintaan Stok Keluar')

@section('content')
    <div class="max-w-4xl" x-data="{
        items: [{ item_id: '', quantity: 1, max: 999 }],
        addItem() { this.items.push({ item_id: '', quantity: 1, max: 999 }) },
        removeItem(i) { if (this.items.length > 1) this.items.splice(i, 1) },
        updateMax(i, id) {
            const item = allItems.find(x => x.id == id);
            if (item) this.items[i].max = item.stock;
        }
    }">

        <div class="bg-white rounded-xl border border-gray-100 shadow-sm">
            <div class="p-6 border-b">
                <h2 class="text-lg font-semibold text-gray-800">Form Permintaan Stok Keluar</h2>
                <p class="text-sm text-gray-500 mt-1">
                    Transaksi akan berstatus <b>Pending</b> sampai di-approve oleh Super Admin.
                </p>
            </div>

            <form action="{{ route('stock-out.store') }}" method="POST" class="p-6 space-y-5">
                @csrf

                <div class="grid grid-cols-2 gap-5">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">Customer *</label>
                        <select name="customer_id" required
                            class="w-full border border-gray-200 rounded-lg px-3 py-2.5 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none bg-white">
                            <option value="">-- Pilih Customer --</option>
                            @foreach ($customers as $customer)
                                <option value="{{ $customer->id }}">
                                    {{ $customer->name }}
                                    @if ($customer->department)
                                        ({{ $customer->department }})
                                    @endif
                                </option>
                            @endforeach
                        </select>
                        @error('customer_id')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">Tanggal *</label>
                        <input type="date" name="date" value="{{ date('Y-m-d') }}" required
                            class="w-full border border-gray-200 rounded-lg px-3 py-2.5 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                    </div>
                </div>

                {{-- Penggunaan --}}
                <div x-data="{ usageType: 'sell' }">
                    <div class="grid grid-cols-2 gap-5">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1.5">
                                Penggunaan <span class="text-red-500">*</span>
                            </label>
                            <select name="usage_type" required x-model="usageType"
                                class="w-full border border-gray-200 rounded-lg px-3 py-2.5 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none bg-white">
                                <option value="sell">💰 Jual</option>
                                <option value="rental">🔄 Rental / Pinjam</option>
                            </select>
                        </div>

                        {{-- Nama Penyewa — muncul jika rental --}}
                        <div x-show="usageType === 'rental'" x-transition>
                            <label class="block text-sm font-medium text-gray-700 mb-1.5">
                                Nama Penyewa <span class="text-red-500">*</span>
                            </label>
                            <input type="text" name="renter_name" :required="usageType === 'rental'"
                                placeholder="Nama orang/perusahaan yang rental"
                                class="w-full border border-gray-200 rounded-lg px-3 py-2.5 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                        </div>

                        {{-- Tanggal Kembali — muncul jika rental --}}
                        <div x-show="usageType === 'rental'" x-transition>
                            <label class="block text-sm font-medium text-gray-700 mb-1.5">
                                Estimasi Tanggal Kembali
                            </label>
                            <input type="date" name="rental_return_date" :min="new Date().toISOString().split('T')[0]"
                                class="w-full border border-gray-200 rounded-lg px-3 py-2.5 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                        </div>
                    </div>

                    {{-- Info rental --}}
                    <div x-show="usageType === 'rental'" x-transition
                        class="mt-3 p-3 bg-blue-50 border border-blue-200 rounded-lg text-xs text-blue-700">
                        <i class="fas fa-info-circle mr-1"></i>
                        Barang rental akan muncul notifikasi pengingat pengembalian setiap 3 hari jika belum dikembalikan.
                    </div>
                </div>

                <!-- Daftar Barang -->
                <div>
                    <div class="flex items-center justify-between mb-3">
                        <label class="text-sm font-medium text-gray-700">Barang yang Diminta *</label>
                        <button type="button" @click="addItem()"
                            class="text-sm text-blue-600 hover:text-blue-800 flex items-center gap-1">
                            <i class="fas fa-plus-circle"></i> Tambah Barang
                        </button>
                    </div>

                    @error('items')
                        <p class="text-red-500 text-xs mb-2">{{ $message }}</p>
                    @enderror

                    <div class="space-y-3">
                        <template x-for="(row, i) in items" :key="i">
                            <div class="flex gap-3 items-start p-3 bg-gray-50 rounded-lg">
                                <div class="flex-1">
                                    <select :name="`items[${i}][item_id]`" x-model="row.item_id"
                                        @change="updateMax(i, $event.target.value)" required
                                        class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none bg-white">
                                        <option value="">-- Pilih Barang --</option>
                                        @foreach ($items as $item)
                                            <option value="{{ $item->id }}" data-stock="{{ $item->stock }}">
                                                {{ $item->code }} - {{ $item->name }}
                                                (Stok: {{ $item->stock }} {{ $item->unit }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="w-32">
                                    <input type="number" :name="`items[${i}][quantity]`" x-model="row.quantity"
                                        :max="row.max" min="1" required placeholder="Jumlah"
                                        class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none bg-white">
                                </div>
                                <button type="button" @click="removeItem(i)" :disabled="items.length === 1"
                                    class="text-red-400 hover:text-red-600 disabled:opacity-30 mt-1.5 px-2">
                                    <i class="fas fa-times"></i>
                                </button>
                            </div>
                        </template>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">Keterangan</label>
                    <textarea name="notes" rows="3" placeholder="Keterangan pengambilan barang..."
                        class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none resize-none">{{ old('notes') }}</textarea>
                </div>

                <div class="flex justify-end gap-3 pt-2 border-t">
                    <a href="{{ route('stock-out.index') }}"
                        class="px-5 py-2 border border-gray-200 rounded-lg text-sm hover:bg-gray-50">
                        Batal
                    </a>
                    <button type="submit"
                        class="px-6 py-2 bg-orange-500 text-white rounded-lg text-sm font-medium hover:bg-orange-600 flex items-center gap-2">
                        <i class="fas fa-paper-plane"></i> Kirim Permintaan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const allItems = @json($items->map(fn($i) => ['id' => $i->id, 'stock' => $i->stock]));
    </script>
@endsection
