@extends('layouts.app')
@section('page-title', 'Manajemen Barang')

@section('content')
<div class="flex flex-col h-[calc(100vh-140px)]"
     x-data="{
         showModal: false,
         showGallery: false,
         galleryImages: [],
         galleryItemName: '',
         editItem: null,
         mode: 'create',
         previews: [],
         openCreate() {
             this.showModal = true;
             this.mode = 'create';
             this.editItem = null;
             this.previews = [];
         },
         openEdit(item) {
             this.showModal = true;
             this.mode = 'edit';
             this.editItem = item;
             this.previews = [];
         },
         openGallery(images, itemName) {
             this.galleryImages = images;
             this.galleryItemName = itemName;
             this.showGallery = true;
         },
         handleFiles(event) {
             this.previews = [];
             const files = event.target.files;
             if (files.length > 5) {
                 alert('Maksimal 5 foto!');
                 event.target.value = '';
                 return;
             }
             for (let i = 0; i < files.length; i++) {
                 if (files[i].size > 1 * 1024 * 1024) {
                     alert('Ukuran file ' + files[i].name + ' terlalu besar! Maksimal 1MB.');
                     event.target.value = '';
                     this.previews = [];
                     return;
                 }
                 this.previews.push(URL.createObjectURL(files[i]));
             }
         }
     }">

    <div class="sticky top-0 bg-gray-50 z-10 pb-4 pt-2">
        <div class="flex flex-col sm:flex-row gap-3">
            <form method="GET" action="{{ route('items.index') }}" class="flex gap-2 flex-1">
                <input type="text" name="search" value="{{ request('search') }}"
                       placeholder="Cari kode atau nama barang..."
                       class="flex-1 border border-gray-200 rounded-lg px-4 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none bg-white">
                <select name="division_id"
                        class="border border-gray-200 rounded-lg px-3 py-2 text-sm bg-white focus:outline-none">
                    <option value="">Semua Divisi</option>
                    @foreach($divisions as $div)
                        <option value="{{ $div->id }}" {{ request('division_id') == $div->id ? 'selected' : '' }}>
                            {{ $div->name }}
                        </option>
                    @endforeach
                </select>
                <label class="flex items-center gap-1.5 text-sm text-gray-600 bg-white border border-gray-200 rounded-lg px-3 py-2 cursor-pointer hover:bg-gray-50">
                    <input type="checkbox" name="low_stock" value="1"
                           {{ request('low_stock') ? 'checked' : '' }} class="rounded">
                    Stok Menipis
                </label>
                <button class="bg-blue-600 text-white px-4 py-2 rounded-lg text-sm hover:bg-blue-700">
                    <i class="fas fa-search"></i>
                </button>
            </form>

            <div class="flex gap-2">
                @can('import-excel')
                <a href="{{ route('items.import.form') }}"
                   class="flex items-center gap-2 bg-green-600 text-white px-4 py-2 rounded-lg text-sm hover:bg-green-700">
                    <i class="fas fa-file-excel"></i> Import
                </a>
                @endcan
                @can('crud-items')
                <button @click="openCreate()"
                        class="flex items-center gap-2 bg-blue-600 text-white px-4 py-2 rounded-lg text-sm hover:bg-blue-700">
                    <i class="fas fa-plus"></i> Tambah Barang
                </button>
                @endcan
            </div>
        </div>
    </div>

    <div class="flex-1 overflow-y-auto bg-white rounded-xl border border-gray-100 shadow-sm">
        <table class="w-full text-sm">
            <thead class="sticky top-0 bg-gray-50 border-b border-gray-200">
                <tr>
                    <th class="text-center px-4 py-3 text-gray-600 font-medium">Foto</th>
                    <th class="text-left px-4 py-3 text-gray-600 font-medium">Kode</th>
                    <th class="text-left px-4 py-3 text-gray-600 font-medium">Nama Barang</th>
                    <th class="text-left px-4 py-3 text-gray-600 font-medium">Divisi</th>
                    <th class="text-left px-4 py-3 text-gray-600 font-medium">Supplier</th>
                    <th class="text-center px-4 py-3 text-gray-600 font-medium">Stok</th>
                    <th class="text-center px-4 py-3 text-gray-600 font-medium">Min Stok</th>
                    <th class="text-center px-4 py-3 text-gray-600 font-medium">Satuan</th>
                    <th class="text-center px-4 py-3 text-gray-600 font-medium">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                @forelse($items as $item)
                @php
                    $mainImage = $item->images->where('is_primary', true)->first()
                                  ?? $item->images->first();
                @endphp
                <tr class="{{ $item->is_low_stock ? 'bg-red-50 hover:bg-red-100' : 'hover:bg-gray-50' }} transition-colors">

                    {{-- Foto Kolom (Diubah agar memicu openGallery saat diklik) --}}
                    <td class="px-4 py-3 text-center">
                        @if($mainImage)
                            <div class="relative inline-block cursor-pointer group" 
                                 @click="openGallery({{ $item->images->toJson() }}, '{{ $item->name }}')">
                                <img src="{{ asset('storage/' . $mainImage->image_path) }}"
                                     alt="{{ $item->name }}"
                                     class="w-10 h-10 object-cover rounded-lg border border-gray-200 mx-auto transition group-hover:scale-105"
                                     onerror="this.style.display='none';">
                                <div class="absolute inset-0 bg-black/10 opacity-0 group-hover:opacity-100 transition rounded-lg flex items-center justify-center">
                                    <i class="fas fa-search-plus text-white text-xs"></i>
                                </div>
                                @if($item->images->count() > 1)
                                    <span class="absolute -top-1 -right-1 bg-blue-500 text-white text-xs w-4 h-4 rounded-full flex items-center justify-center font-bold">
                                        {{ $item->images->count() }}
                                    </span>
                                @endif
                            </div>
                        @elseif($item->image)
                            {{-- Backward compatibility kolom image lama --}}
                            <div class="relative inline-block cursor-pointer group" 
                                 @click="openGallery([{id: 0, image_path: '{{ $item->image }}'}], '{{ $item->name }}')">
                                <img src="{{ asset('storage/' . $item->image) }}"
                                     alt="{{ $item->name }}"
                                     class="w-10 h-10 object-cover rounded-lg border border-gray-200 mx-auto transition group-hover:scale-105"
                                     onerror="this.style.display='none';">
                            </div>
                        @else
                            <div class="w-10 h-10 bg-gray-100 rounded-lg flex items-center justify-center mx-auto">
                                <i class="fas fa-image text-gray-300 text-sm"></i>
                            </div>
                        @endif
                    </td>

                    <td class="px-4 py-3 font-mono text-xs text-gray-600">{{ $item->code }}</td>
                    <td class="px-4 py-3">
                        <div class="font-medium text-gray-800">{{ $item->name }}</div>
                        @if($item->is_low_stock)
                            <span class="text-xs text-red-600 font-medium">⚠ Stok menipis</span>
                        @endif
                    </td>
                    <td class="px-4 py-3">
                        <span class="px-2 py-0.5 bg-blue-50 text-blue-700 rounded text-xs">
                            {{ $item->division->name }}
                        </span>
                    </td>
                    <td class="px-4 py-3 text-gray-600">{{ $item->supplier?->name ?? '-' }}</td>
                    <td class="px-4 py-3 text-center">
                        <span class="font-bold {{ $item->is_low_stock ? 'text-red-600' : 'text-gray-800' }}">
                            {{ number_format($item->stock) }}
                        </span>
                    </td>
                    <td class="px-4 py-3 text-center text-gray-500">{{ number_format($item->minimum_stock) }}</td>
                    <td class="px-4 py-3 text-center text-gray-500">{{ $item->unit }}</td>
                    <td class="px-4 py-3 text-center">
                        @can('crud-items')
                        <div class="flex items-center justify-center gap-2">
                            <button @click="openEdit({{ $item->load('images')->toJson() }})"
                                    class="text-blue-500 hover:text-blue-700 text-xs px-2 py-1 rounded hover:bg-blue-50">
                                <i class="fas fa-edit"></i>
                            </button>
                            <form action="{{ route('items.destroy', $item) }}" method="POST"
                                  onsubmit="return confirm('Hapus barang {{ $item->name }}?')">
                                @csrf @method('DELETE')
                                <button class="text-red-500 hover:text-red-700 text-xs px-2 py-1 rounded hover:bg-red-50">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                        </div>
                        @endcan
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="9" class="text-center py-12 text-gray-400">
                        <i class="fas fa-boxes text-4xl mb-3 block"></i>
                        Tidak ada barang ditemukan
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $items->links() }}</div>

    <div x-show="showModal" x-cloak
         class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4"
         @click.self="showModal = false">
        <div class="bg-white rounded-2xl shadow-xl w-full max-w-2xl max-h-[90vh] overflow-y-auto">

            {{-- Header Modal --}}
            <div class="flex items-center justify-between p-6 border-b">
                <h2 class="text-lg font-semibold"
                    x-text="mode === 'create' ? 'Tambah Barang' : 'Edit Barang'"></h2>
                <button @click="showModal = false" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            {{-- Form --}}
            <form :action="mode === 'create' ? '{{ route('items.store') }}' : `/items/${editItem?.id}`"
                  method="POST"
                  enctype="multipart/form-data"
                  class="p-6 space-y-4">
                @csrf
                <input type="hidden" name="_method" :value="mode === 'edit' ? 'PUT' : 'POST'">

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Kode Barang *</label>
                        <input type="text" name="code" :value="editItem?.code ?? ''" required
                               class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Nama Barang *</label>
                        <input type="text" name="name" :value="editItem?.name ?? ''" required
                               class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Satuan *</label>
                        <input type="text" name="unit" :value="editItem?.unit ?? 'pcs'"
                               placeholder="pcs, kg, liter..." required
                               class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                    </div>
                    <div x-show="mode === 'create'">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Stok Awal</label>
                        <input type="number" name="stock" :value="editItem?.stock ?? 0" min="0"
                               class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Minimum Stok *</label>
                        <input type="number" name="minimum_stock" :value="editItem?.minimum_stock ?? 0"
                               min="0" required
                               class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Divisi *</label>
                        <select name="division_id" required
                                class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none">
                            @foreach($divisions as $div)
                                <option value="{{ $div->id }}"
                                        :selected="editItem?.division_id == {{ $div->id }}">
                                    {{ $div->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Supplier</label>
                        <select name="supplier_id"
                                class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none">
                            <option value="">-- Tanpa Supplier --</option>
                            @foreach($suppliers as $sup)
                                <option value="{{ $sup->id }}"
                                        :selected="editItem?.supplier_id == {{ $sup->id }}">
                                    {{ $sup->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Lokasi Gudang</label>
                        <input type="text" name="location" :value="editItem?.location ?? ''"
                               class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                    </div>
                </div>

                {{-- Deskripsi --}}
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Deskripsi</label>
                    <textarea name="description" rows="2"
                              class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none"
                              x-text="editItem?.description ?? ''"></textarea>
                </div>

                {{-- Multiple Foto Barang --}}
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        Foto Barang
                        <span class="text-gray-400 font-normal">(maksimal 5 foto)</span>
                    </label>

                    {{-- Preview foto existing saat edit --}}
                    <div x-show="mode === 'edit' && editItem?.images?.length > 0" class="mb-3">
                        <p class="text-xs text-gray-500 mb-2">
                            Foto saat ini — centang <span class="text-red-500">✕</span> untuk hapus:
                        </p>
                        <div class="flex flex-wrap gap-2">
                            <template x-if="editItem?.images">
                                <template x-for="img in editItem.images" :key="img.id">
                                    <div class="relative" x-data="{ checked: false }">
                                        <img :src="`/storage/${img.image_path}`"
                                             class="w-20 h-20 object-cover rounded-lg border border-gray-200 transition-opacity"
                                             :class="checked ? 'opacity-40' : 'opacity-100'">

                                        {{-- Badge primary --}}
                                        <span x-show="img.is_primary"
                                              class="absolute bottom-0 left-0 bg-blue-500 text-white text-xs px-1 py-0.5 rounded-bl-lg rounded-tr-lg">
                                            Utama
                                        </span>

                                        {{-- Tombol hapus --}}
                                        <label class="absolute top-0 right-0 cursor-pointer">
                                            <input type="checkbox"
                                                   name="delete_images[]"
                                                   :value="img.id"
                                                   x-model="checked"
                                                   class="hidden">
                                            <div class="w-5 h-5 rounded-full flex items-center justify-center text-xs font-bold transition-colors"
                                                 :class="checked
                                                     ? 'bg-red-500 text-white'
                                                     : 'bg-white border border-gray-300 text-gray-400'">
                                                ✕
                                            </div>
                                        </label>
                                    </div>
                                </template>
                            </template>
                        </div>
                    </div>

                    {{-- Upload foto baru --}}
                    <input type="file"
                           name="images[]"
                           accept="image/jpg,image/jpeg,image/png,image/webp"
                           multiple
                           class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm
                                  file:mr-3 file:py-1 file:px-3 file:rounded file:border-0
                                  file:text-sm file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100"
                           @change="handleFiles($event)">

                    {{-- Preview foto baru --}}
                    <div x-show="previews.length > 0" class="mt-2">
                        <p class="text-xs text-gray-500 mb-2">Preview foto baru:</p>
                        <div class="flex flex-wrap gap-2">
                            <template x-for="(prev, i) in previews" :key="i">
                                <div class="relative">
                                    <img :src="prev"
                                         class="w-20 h-20 object-cover rounded-lg border border-gray-200">
                                    <span x-show="i === 0"
                                          class="absolute bottom-0 left-0 bg-blue-500 text-white text-xs px-1 py-0.5 rounded-bl-lg rounded-tr-lg">
                                        Utama
                                    </span>
                                </div>
                            </template>
                        </div>
                    </div>

                    <p class="text-xs text-gray-400 mt-1">
                        Format: JPG, PNG, WEBP. Maks 1MB per foto. Foto pertama jadi foto utama.
                    </p>
                </div>

                {{-- Tombol Submit --}}
                <div class="flex justify-end gap-3 pt-2 border-t">
                    <button type="button" @click="showModal = false"
                            class="px-5 py-2 border border-gray-200 rounded-lg text-sm hover:bg-gray-50">
                        Batal
                    </button>
                    <button type="submit"
                            class="px-5 py-2 bg-blue-600 text-white rounded-lg text-sm hover:bg-blue-700 flex items-center gap-2">
                        <i class="fas fa-save"></i>
                        <span x-text="mode === 'create' ? 'Simpan' : 'Update'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div x-show="showGallery" x-cloak
         class="fixed inset-0 bg-black/70 flex items-center justify-center z-50 p-4"
         @click.self="showGallery = false"
         x-transition>
        <div class="bg-white rounded-2xl shadow-xl w-full max-w-xl overflow-hidden">
            
            {{-- Header --}}
            <div class="flex items-center justify-between p-4 border-b">
                <h3 class="font-medium text-gray-800">
                    Detail Foto: <span class="font-semibold text-blue-600" x-text="galleryItemName"></span>
                </h3>
                <button @click="showGallery = false" class="text-gray-400 hover:text-gray-600 p-1">
                    <i class="fas fa-times text-lg"></i>
                </button>
            </div>

            {{-- Body Grid Images --}}
            <div class="p-6 overflow-y-auto max-h-[70vh]">
                <div class="grid grid-cols-2 gap-4">
                    <template x-for="(img, idx) in galleryImages" :key="idx">
                        <div class="group relative border border-gray-100 rounded-xl overflow-hidden bg-gray-50 shadow-sm">
                            <img :src="`/storage/${img.image_path}`" 
                                 class="w-full h-44 object-cover transition duration-300 group-hover:scale-105">
                            
                            {{-- Indikator Foto Utama --}}
                            <template x-if="img.is_primary">
                                <span class="absolute top-2 left-2 bg-blue-600 text-white text-[10px] uppercase font-bold px-2 py-0.5 rounded shadow">
                                    Utama
                                </span>
                            </template>

                            {{-- Tombol Buka Tab Baru --}}
                            <a :href="`/storage/${img.image_path}`" target="_blank" 
                               class="absolute bottom-2 right-2 bg-white/90 hover:bg-white text-gray-700 w-7 h-7 rounded-full flex items-center justify-center shadow opacity-0 group-hover:opacity-100 transition duration-200">
                                <i class="fas fa-external-link-alt text-xs"></i>
                            </a>
                        </div>
                    </template>
                </div>
            </div>

            {{-- Footer --}}
            <div class="p-4 bg-gray-50 border-t flex justify-end">
                <button @click="showGallery = false" class="px-4 py-2 bg-gray-800 text-white text-sm rounded-lg hover:bg-gray-900">
                    Tutup
                </button>
            </div>
        </div>
    </div>
    </div>
@endsection