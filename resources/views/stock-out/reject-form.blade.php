@extends('layouts.app')
@section('page-title', 'Tolak Transaksi')

@section('content')
<div class="max-w-lg mt-2">
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm">
        <div class="p-6 border-b flex items-center gap-3">
            <div class="w-10 h-10 bg-red-100 rounded-xl flex items-center justify-center">
                <i class="fas fa-times text-red-500"></i>
            </div>
            <div>
                <h2 class="text-lg font-semibold text-gray-800">Tolak Transaksi</h2>
                <p class="text-xs text-gray-400 font-mono">{{ $stockOut->reference_number }}</p>
            </div>
        </div>

        <div class="p-6">
            {{-- Info transaksi --}}
            <div class="bg-gray-50 rounded-xl p-4 mb-5 space-y-2 text-sm">
                <div class="flex justify-between">
                    <span class="text-gray-400">Customer</span>
                    <span class="font-medium">{{ $stockOut->customer->name }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-400">Tanggal</span>
                    <span class="font-medium">{{ $stockOut->date->format('d/m/Y') }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-400">Dibuat Oleh</span>
                    <span class="font-medium">{{ $stockOut->creator->name }}</span>
                </div>
                @foreach($stockOut->items as $outItem)
                <div class="flex justify-between">
                    <span class="text-gray-400">{{ $outItem->item->name }}</span>
                    <span class="font-medium text-orange-600">
                        × {{ $outItem->quantity }} {{ $outItem->item->unit }}
                    </span>
                </div>
                @endforeach
            </div>

            <form action="{{ route('stock-out.reject', $stockOut) }}" method="POST">
                @csrf
                <div class="mb-5">
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">
                        Alasan Penolakan <span class="text-red-500">*</span>
                    </label>
                    <textarea name="notes" rows="4" required minlength="5"
                              placeholder="Tuliskan alasan penolakan..."
                              class="w-full border border-gray-200 rounded-lg px-3 py-2.5 text-sm focus:ring-2 focus:ring-red-500 focus:outline-none resize-none"></textarea>
                </div>
                <div class="flex justify-end gap-3">
                    <a href="{{ route('stock-out.approval') }}"
                       class="px-5 py-2 border border-gray-200 rounded-lg text-sm hover:bg-gray-50">
                        Batal
                    </a>
                    <button type="submit"
                            class="px-5 py-2 bg-red-500 text-white rounded-lg text-sm hover:bg-red-600 flex items-center gap-2">
                        <i class="fas fa-times"></i> Tolak Transaksi
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection