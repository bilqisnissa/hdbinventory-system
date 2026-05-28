@extends('layouts.app')
@section('page-title', 'Stok Masuk')

@section('content')
<div class="space-y-4 mt-2">

    <!-- Header + Search -->
    <div class="flex flex-col sm:flex-row gap-3">
        <form method="GET" action="{{ route('stock-in.index') }}" class="flex gap-2 flex-1">
            <input type="text" name="search" value="{{ request('search') }}"
                   placeholder="Cari no. referensi atau nama barang..."
                   class="flex-1 border border-gray-200 rounded-lg px-4 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none bg-white">
            <input type="date" name="date_from" value="{{ request('date_from') }}"
                   class="border border-gray-200 rounded-lg px-3 py-2 text-sm bg-white focus:outline-none">
            <input type="date" name="date_to" value="{{ request('date_to') }}"
                   class="border border-gray-200 rounded-lg px-3 py-2 text-sm bg-white focus:outline-none">
            <button class="bg-blue-600 text-white px-4 py-2 rounded-lg text-sm hover:bg-blue-700">
                <i class="fas fa-search"></i>
            </button>
            @if(request()->hasAny(['search', 'date_from', 'date_to']))
                <a href="{{ route('stock-in.index') }}"
                   class="bg-gray-100 text-gray-600 px-4 py-2 rounded-lg text-sm hover:bg-gray-200">
                    Reset
                </a>
            @endif
        </form>

        @can('create-stock-in')
        <a href="{{ route('stock-in.create') }}"
           class="flex items-center gap-2 bg-green-600 text-white px-4 py-2 rounded-lg text-sm hover:bg-green-700 whitespace-nowrap">
            <i class="fas fa-plus"></i> Stok Masuk
        </a>
        @endcan
    </div>

    <!-- Table -->
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 border-b border-gray-200">
                <tr>
                    <th class="text-left px-4 py-3 text-gray-600 font-medium">No. Referensi</th>
                    <th class="text-left px-4 py-3 text-gray-600 font-medium">Tanggal</th>
                    <th class="text-left px-4 py-3 text-gray-600 font-medium">Barang</th>
                    <th class="text-left px-4 py-3 text-gray-600 font-medium">Divisi</th>
                    <th class="text-left px-4 py-3 text-gray-600 font-medium">Supplier</th>
                    <th class="text-center px-4 py-3 text-gray-600 font-medium">Jumlah</th>
                    <th class="text-center px-4 py-3 text-gray-600 font-medium">Stok Sebelum</th>
                    <th class="text-center px-4 py-3 text-gray-600 font-medium">Stok Sesudah</th>
                    <th class="text-left px-4 py-3 text-gray-600 font-medium">Dicatat Oleh</th>
                    <th class="text-left px-4 py-3 text-gray-600 font-medium">Keterangan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                @forelse($stockIns as $stockIn)
                <tr class="hover:bg-gray-50 transition-colors">
                    <td class="px-4 py-3">
                        <span class="font-mono text-xs bg-gray-100 text-gray-700 px-2 py-1 rounded">
                            {{ $stockIn->reference_number }}
                        </span>
                    </td>
                    <td class="px-4 py-3 text-gray-600">
                        {{ $stockIn->date->format('d/m/Y') }}
                    </td>
                    <td class="px-4 py-3">
                        <div class="font-medium text-gray-800">{{ $stockIn->item->name }}</div>
                        <div class="text-xs text-gray-400">{{ $stockIn->item->code }}</div>
                    </td>
                    <td class="px-4 py-3">
                        <span class="px-2 py-0.5 bg-blue-50 text-blue-700 rounded text-xs">
                            {{ $stockIn->item->division->name }}
                        </span>
                    </td>
                    <td class="px-4 py-3 text-gray-600">
                        {{ $stockIn->supplier?->name ?? '-' }}
                    </td>
                    <td class="px-4 py-3 text-center">
                        <span class="font-bold text-green-600">+{{ number_format($stockIn->quantity) }}</span>
                    </td>
                    <td class="px-4 py-3 text-center text-gray-500">
                        {{ number_format($stockIn->stock_before) }}
                    </td>
                    <td class="px-4 py-3 text-center text-gray-700 font-medium">
                        {{ number_format($stockIn->stock_after) }}
                    </td>
                    <td class="px-4 py-3 text-gray-600">
                        {{ $stockIn->creator->name }}
                    </td>
                    <td class="px-4 py-3 text-gray-500 max-w-xs truncate">
                        {{ $stockIn->notes ?? '-' }}
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="10" class="text-center py-12 text-gray-400">
                        <i class="fas fa-arrow-down text-4xl mb-3 block text-gray-300"></i>
                        Belum ada data stok masuk
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <div>{{ $stockIns->links() }}</div>

</div>
@endsection