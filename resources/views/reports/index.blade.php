@extends('layouts.app')
@section('page-title', 'Laporan')

@section('content')
<div class="space-y-6 mt-2">

    <!-- Export PDF & Excel -->
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-6">
        <h3 class="text-base font-semibold text-gray-800 mb-4">
            <i class="fas fa-file-export text-blue-500 mr-2"></i> Export Laporan
        </h3>
        <form method="GET" id="reportForm" class="space-y-4">
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">Jenis Laporan</label>
                    <select name="type" required
                            class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none bg-white">
                        <option value="stock">Laporan Stok Barang</option>
                        <option value="stock_in">Laporan Stok Masuk</option>
                        <option value="stock_out">Laporan Stok Keluar</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">Dari Tanggal</label>
                    <input type="date" name="date_from"
                           class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">Sampai Tanggal</label>
                    <input type="date" name="date_to"
                           class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none">
                </div>
                <div class="flex items-end gap-2">
                    <button type="submit"
                            formaction="{{ route('reports.pdf') }}"
                            class="flex-1 flex items-center justify-center gap-2 bg-red-600 text-white px-4 py-2 rounded-lg text-sm hover:bg-red-700">
                        <i class="fas fa-file-pdf"></i> PDF
                    </button>
                    <button type="submit"
                            formaction="{{ route('reports.excel') }}"
                            class="flex-1 flex items-center justify-center gap-2 bg-green-600 text-white px-4 py-2 rounded-lg text-sm hover:bg-green-700">
                        <i class="fas fa-file-excel"></i> Excel
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- Kirim WhatsApp -->
    @can('send-whatsapp')
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-6">
        <h3 class="text-base font-semibold text-gray-800 mb-4">
            <i class="fab fa-whatsapp text-green-500 mr-2"></i> Kirim Laporan WhatsApp
        </h3>
        <form method="POST" action="{{ route('reports.whatsapp.send') }}" class="flex flex-wrap gap-3 items-end">
            @csrf
            <div class="flex-1 min-w-48">
                <label class="block text-sm font-medium text-gray-700 mb-1.5">
                    Nomor Tujuan
                    <span class="text-gray-400 font-normal">(kosongkan untuk pakai default)</span>
                </label>
                <input type="text" name="target_number" placeholder="628xxxxxxxxx"
                       class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-green-500 focus:outline-none">
            </div>
            <button type="submit"
                    class="flex items-center gap-2 bg-green-600 text-white px-5 py-2 rounded-lg text-sm hover:bg-green-700"
                    onclick="return confirm('Kirim laporan sekarang?')">
                <i class="fab fa-whatsapp"></i> Kirim Sekarang
            </button>

            {{-- Tombol pengaturan hanya untuk super-admin --}}
            @role('super-admin')
            <a href="{{ route('reports.whatsapp.settings') }}"
               class="flex items-center gap-2 bg-gray-100 text-gray-600 px-4 py-2 rounded-lg text-sm hover:bg-gray-200">
                <i class="fas fa-cog"></i> Pengaturan
            </a>
            @endrole
        </form>

        {{-- Info nomor default --}}
        @role('super-admin')
        <div class="mt-3 p-3 bg-gray-50 rounded-lg text-xs text-gray-500 flex items-center gap-2">
            <i class="fas fa-info-circle text-blue-400"></i>
            Nomor default saat ini:
            <span class="font-medium text-gray-700">
                {{ \App\Models\WhatsappSetting::get('wa_number', 'Belum diatur') }}
            </span>
        </div>
        @endrole
    </div>
    @endcan

</div>
@endsection