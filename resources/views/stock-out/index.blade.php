@extends('layouts.app')
@section('page-title', 'Stok Keluar')

@section('content')
<div class="space-y-4 mt-2">

    <!-- Header + Filter -->
    <div class="flex flex-col gap-3">
        <form method="GET" action="{{ route('stock-out.index') }}" class="flex flex-wrap gap-2">
            <input type="text" name="search" value="{{ request('search') }}"
                   placeholder="Cari no. referensi atau customer..."
                   class="flex-1 min-w-48 border border-gray-200 rounded-lg px-4 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none bg-white">

            <select name="customer_id"
                    class="border border-gray-200 rounded-lg px-3 py-2 text-sm bg-white focus:outline-none">
                <option value="">Semua Customer</option>
                @foreach($customers as $customer)
                    <option value="{{ $customer->id }}"
                            {{ request('customer_id') == $customer->id ? 'selected' : '' }}>
                        {{ $customer->name }}
                    </option>
                @endforeach
            </select>

            <select name="status"
                    class="border border-gray-200 rounded-lg px-3 py-2 text-sm bg-white focus:outline-none">
                <option value="">Semua Status</option>
                <option value="pending"  {{ request('status') === 'pending'  ? 'selected' : '' }}>Pending</option>
                <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>Approved</option>
                <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>Rejected</option>
            </select>

            <input type="date" name="date_from" value="{{ request('date_from') }}"
                   class="border border-gray-200 rounded-lg px-3 py-2 text-sm bg-white focus:outline-none">
            <input type="date" name="date_to" value="{{ request('date_to') }}"
                   class="border border-gray-200 rounded-lg px-3 py-2 text-sm bg-white focus:outline-none">

            <button type="submit"
                    class="bg-blue-600 text-white px-4 py-2 rounded-lg text-sm hover:bg-blue-700">
                <i class="fas fa-search"></i> Cari
            </button>

            @if(request()->hasAny(['search', 'customer_id', 'status', 'date_from', 'date_to']))
                <a href="{{ route('stock-out.index') }}"
                   class="bg-gray-100 text-gray-600 px-4 py-2 rounded-lg text-sm hover:bg-gray-200">
                    <i class="fas fa-times"></i> Reset
                </a>
            @endif

            @can('create-stock-out')
            <a href="{{ route('stock-out.create') }}"
               class="ml-auto flex items-center gap-2 bg-orange-500 text-white px-4 py-2 rounded-lg text-sm hover:bg-orange-600 whitespace-nowrap">
                <i class="fas fa-plus"></i> Stok Keluar
            </a>
            @endcan
        </form>
    </div>

    <!-- Summary Cards -->
    <div class="grid grid-cols-3 gap-4">
        <div class="bg-yellow-50 border border-yellow-200 rounded-xl p-4 flex items-center gap-3">
            <div class="w-10 h-10 bg-yellow-100 rounded-lg flex items-center justify-center">
                <i class="fas fa-clock text-yellow-600"></i>
            </div>
            <div>
                <p class="text-xs text-yellow-600 font-medium">Pending</p>
                <p class="text-xl font-bold text-yellow-700">
                    {{ $stockOuts->where('status', 'pending')->count() }}
                </p>
            </div>
        </div>
        <div class="bg-green-50 border border-green-200 rounded-xl p-4 flex items-center gap-3">
            <div class="w-10 h-10 bg-green-100 rounded-lg flex items-center justify-center">
                <i class="fas fa-check text-green-600"></i>
            </div>
            <div>
                <p class="text-xs text-green-600 font-medium">Approved</p>
                <p class="text-xl font-bold text-green-700">
                    {{ $stockOuts->where('status', 'approved')->count() }}
                </p>
            </div>
        </div>
        <div class="bg-red-50 border border-red-200 rounded-xl p-4 flex items-center gap-3">
            <div class="w-10 h-10 bg-red-100 rounded-lg flex items-center justify-center">
                <i class="fas fa-times text-red-600"></i>
            </div>
            <div>
                <p class="text-xs text-red-600 font-medium">Rejected</p>
                <p class="text-xl font-bold text-red-700">
                    {{ $stockOuts->where('status', 'rejected')->count() }}
                </p>
            </div>
        </div>
    </div>

    <!-- Table -->
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 border-b border-gray-200">
                <tr>
                    <th class="text-left px-4 py-3 text-gray-600 font-medium whitespace-nowrap">No. Referensi</th>
                    <th class="text-left px-4 py-3 text-gray-600 font-medium whitespace-nowrap">Tanggal</th>
                    <th class="text-left px-4 py-3 text-gray-600 font-medium whitespace-nowrap">Customer</th>
                    <th class="text-left px-4 py-3 text-gray-600 font-medium whitespace-nowrap">Barang</th>
                    <th class="text-center px-4 py-3 text-gray-600 font-medium whitespace-nowrap">Status</th>
                    <th class="text-left px-4 py-3 text-gray-600 font-medium whitespace-nowrap">Approved By</th>
                    <th class="text-left px-4 py-3 text-gray-600 font-medium whitespace-nowrap">Approved At</th>
                    <th class="text-left px-4 py-3 text-gray-600 font-medium whitespace-nowrap">Dibuat Oleh</th>
                    <th class="text-left px-4 py-3 text-gray-600 font-medium whitespace-nowrap">Keterangan</th>
                    {{-- Kolom aksi hanya tampil untuk super-admin --}}
                    @role('super-admin')
                    <th class="text-center px-4 py-3 text-gray-600 font-medium whitespace-nowrap">Aksi</th>
                    @endrole
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                @forelse($stockOuts as $stockOut)
                <tr class="hover:bg-gray-50 transition-colors" x-data="{ showReject: false }">

                    {{-- No Referensi --}}
                    <td class="px-4 py-3">
                        <span class="font-mono text-xs bg-gray-100 text-gray-700 px-2 py-1 rounded">
                            {{ $stockOut->reference_number }}
                        </span>
                    </td>

                    {{-- Tanggal --}}
                    <td class="px-4 py-3 text-gray-600 whitespace-nowrap">
                        {{ $stockOut->date->format('d/m/Y') }}
                    </td>

                    {{-- Customer --}}
                    <td class="px-4 py-3">
                        <div class="font-medium text-gray-800">{{ $stockOut->customer->name }}</div>
                        @if($stockOut->customer->department)
                            <div class="text-xs text-gray-400">{{ $stockOut->customer->department }}</div>
                        @endif
                    </td>

                    {{-- Barang --}}
                    <td class="px-4 py-3">
                        <div class="space-y-1">
                            @foreach($stockOut->items as $outItem)
                                <div class="flex items-center gap-1.5">
                                    <span class="w-1.5 h-1.5 rounded-full bg-orange-400 shrink-0"></span>
                                    <span class="text-xs text-gray-700">{{ $outItem->item->name }}</span>
                                    <span class="text-xs font-medium text-orange-600 whitespace-nowrap">
                                        × {{ number_format($outItem->quantity) }} {{ $outItem->item->unit }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </td>

                    {{-- Status: semua role bisa lihat --}}
                    <td class="px-4 py-3 text-center whitespace-nowrap">
                        @if($stockOut->status === 'pending')
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-yellow-50 text-yellow-700 border border-yellow-200 rounded-full text-xs font-medium">
                                <span class="w-1.5 h-1.5 bg-yellow-500 rounded-full animate-pulse"></span>
                                Pending
                            </span>
                            {{-- Keterangan tambahan untuk admin (bukan super-admin) --}}
                            @unlessrole('super-admin')
                                <p class="text-xs text-gray-400 mt-1">Menunggu approval Super Admin</p>
                            @endunlessrole

                        @elseif($stockOut->status === 'approved')
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-green-50 text-green-700 border border-green-200 rounded-full text-xs font-medium">
                                <i class="fas fa-check text-xs"></i>
                                Approved
                            </span>
                            @if($stockOut->approver)
                                <p class="text-xs text-gray-400 mt-1">
                                    oleh {{ $stockOut->approver->name }}
                                </p>
                            @endif

                        @else
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-red-50 text-red-700 border border-red-200 rounded-full text-xs font-medium">
                                <i class="fas fa-times text-xs"></i>
                                Rejected
                            </span>
                            @if($stockOut->approver)
                                <p class="text-xs text-gray-400 mt-1">
                                    oleh {{ $stockOut->approver->name }}
                                </p>
                            @endif
                        @endif
                    </td>

                    {{-- Approved By --}}
                    <td class="px-4 py-3 text-gray-600 text-sm whitespace-nowrap">
                        {{ $stockOut->approver?->name ?? '-' }}
                    </td>

                    {{-- Approved At --}}
                    <td class="px-4 py-3 text-gray-500 text-xs whitespace-nowrap">
                        {{ $stockOut->approved_at?->format('d/m/Y H:i') ?? '-' }}
                    </td>

                    {{-- Dibuat Oleh --}}
                    <td class="px-4 py-3 text-gray-600 whitespace-nowrap">
                        {{ $stockOut->creator->name }}
                    </td>

                    {{-- Keterangan --}}
                    <td class="px-4 py-3 text-gray-500 text-xs max-w-xs">
                        <div class="truncate">{{ $stockOut->notes ?? '-' }}</div>
                        @if($stockOut->approval_notes)
                            <div class="text-xs mt-0.5 {{ $stockOut->status === 'rejected' ? 'text-red-500' : 'text-gray-400' }}">
                                <i class="fas fa-comment-alt mr-0.5"></i>
                                {{ $stockOut->approval_notes }}
                            </div>
                        @endif
                    </td>

                    {{-- Aksi Approve/Reject: HANYA super-admin --}}
                    @role('super-admin')
                    <td class="px-4 py-3 text-center whitespace-nowrap">
                        @if($stockOut->isPending())
                            <div class="flex items-center justify-center gap-2">

                                {{-- Tombol Approve --}}
                                <form action="{{ route('stock-out.approve', $stockOut) }}" method="POST"
                                      onsubmit="return confirm('Approve transaksi {{ $stockOut->reference_number }}?\nStok akan langsung berkurang.')">
                                    @csrf
                                    <button type="submit"
                                            class="flex items-center gap-1 px-3 py-1.5 bg-green-600 text-white rounded-lg text-xs hover:bg-green-700 transition-colors">
                                        <i class="fas fa-check"></i> Approve
                                    </button>
                                </form>

                                {{-- Tombol Reject --}}
                                <button @click="showReject = true"
                                        class="flex items-center gap-1 px-3 py-1.5 bg-red-500 text-white rounded-lg text-xs hover:bg-red-600 transition-colors">
                                    <i class="fas fa-times"></i> Reject
                                </button>
                            </div>

                        @elseif($stockOut->status === 'approved')
                            <span class="text-xs text-green-500">
                                <i class="fas fa-check-circle mr-1"></i>Selesai
                            </span>

                        @else
                            <span class="text-xs text-red-400">
                                <i class="fas fa-ban mr-1"></i>Ditolak
                            </span>
                        @endif

                        {{-- Modal Reject --}}
                        <div x-show="showReject" x-cloak
                             class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4"
                             @click.self="showReject = false">
                            <div class="bg-white rounded-2xl shadow-xl w-full max-w-md p-6"
                                 @click.stop>
                                <div class="flex items-center gap-3 mb-4">
                                    <div class="w-10 h-10 bg-red-100 rounded-xl flex items-center justify-center shrink-0">
                                        <i class="fas fa-times text-red-500"></i>
                                    </div>
                                    <div>
                                        <h3 class="text-base font-semibold text-gray-800">Tolak Transaksi</h3>
                                        <p class="text-xs text-gray-400 font-mono">{{ $stockOut->reference_number }}</p>
                                    </div>
                                </div>

                                {{-- Info ringkas --}}
                                <div class="bg-gray-50 rounded-xl p-3 mb-4 space-y-1.5 text-xs">
                                    <div class="flex justify-between">
                                        <span class="text-gray-400">Customer</span>
                                        <span class="font-medium text-gray-700">{{ $stockOut->customer->name }}</span>
                                    </div>
                                    <div class="flex justify-between">
                                        <span class="text-gray-400">Tanggal</span>
                                        <span class="font-medium text-gray-700">{{ $stockOut->date->format('d/m/Y') }}</span>
                                    </div>
                                    <div class="flex justify-between">
                                        <span class="text-gray-400">Dibuat Oleh</span>
                                        <span class="font-medium text-gray-700">{{ $stockOut->creator->name }}</span>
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
                                    <div class="mb-4">
                                        <label class="block text-sm font-medium text-gray-700 mb-1.5">
                                            Alasan Penolakan <span class="text-red-500">*</span>
                                        </label>
                                        <textarea name="notes" rows="3" required minlength="5"
                                                  placeholder="Tuliskan alasan penolakan (minimal 5 karakter)..."
                                                  class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-red-500 focus:outline-none resize-none"></textarea>
                                    </div>
                                    <div class="flex justify-end gap-3">
                                        <button type="button" @click="showReject = false"
                                                class="px-4 py-2 border border-gray-200 rounded-lg text-sm hover:bg-gray-50">
                                            Batal
                                        </button>
                                        <button type="submit"
                                                class="px-4 py-2 bg-red-500 text-white rounded-lg text-sm hover:bg-red-600 flex items-center gap-2">
                                            <i class="fas fa-times"></i> Tolak Transaksi
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>

                    </td>
                    @endrole

                </tr>
                @empty
                <tr>
                    <td colspan="10" class="text-center py-16 text-gray-400">
                        <i class="fas fa-arrow-up text-5xl mb-3 block text-gray-200"></i>
                        <p class="font-medium">Belum ada data stok keluar</p>
                        <p class="text-xs mt-1">Klik tombol "Stok Keluar" untuk membuat permintaan baru</p>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <div>{{ $stockOuts->links() }}</div>

</div>
@endsection