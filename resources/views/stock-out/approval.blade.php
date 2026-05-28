@extends('layouts.app')
@section('page-title', 'Approval Stok Keluar')

@section('content')
<div class="space-y-4 mt-2">

    <!-- Stats -->
    <div class="grid grid-cols-3 gap-3">
        <div class="bg-yellow-50 border border-yellow-200 rounded-xl p-3 flex items-center gap-2">
            <div class="w-9 h-9 bg-yellow-100 rounded-lg flex items-center justify-center shrink-0">
                <i class="fas fa-clock text-yellow-600 text-sm"></i>
            </div>
            <div>
                <p class="text-xs text-yellow-600 font-medium leading-tight">Menunggu</p>
                <p class="text-xl font-bold text-yellow-700">{{ $pendingCount }}</p>
            </div>
        </div>
        <div class="bg-green-50 border border-green-200 rounded-xl p-3 flex items-center gap-2">
            <div class="w-9 h-9 bg-green-100 rounded-lg flex items-center justify-center shrink-0">
                <i class="fas fa-check text-green-600 text-sm"></i>
            </div>
            <div>
                <p class="text-xs text-green-600 font-medium leading-tight">Approved</p>
                <p class="text-xl font-bold text-green-700">{{ $approvedToday }}</p>
            </div>
        </div>
        <div class="bg-red-50 border border-red-200 rounded-xl p-3 flex items-center gap-2">
            <div class="w-9 h-9 bg-red-100 rounded-lg flex items-center justify-center shrink-0">
                <i class="fas fa-times text-red-600 text-sm"></i>
            </div>
            <div>
                <p class="text-xs text-red-600 font-medium leading-tight">Rejected</p>
                <p class="text-xl font-bold text-red-700">{{ $rejectedToday }}</p>
            </div>
        </div>
    </div>

    <!-- Filter -->
    <form method="GET" action="{{ route('stock-out.approval') }}"
          class="flex flex-col sm:flex-row flex-wrap gap-2">
        <input type="text" name="search" value="{{ request('search') }}"
               placeholder="Cari no. referensi atau customer..."
               class="w-full sm:flex-1 border border-gray-200 rounded-lg px-4 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none bg-white">

        <div class="flex gap-2 flex-wrap">
            <select name="status" class="flex-1 border border-gray-200 rounded-lg px-3 py-2 text-sm bg-white focus:outline-none">
                <option value="">Semua Status</option>
                <option value="pending"  {{ request('status') === 'pending'  ? 'selected' : '' }}>Pending</option>
                <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>Approved</option>
                <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>Rejected</option>
            </select>

            <select name="division_id" class="flex-1 border border-gray-200 rounded-lg px-3 py-2 text-sm bg-white focus:outline-none">
                <option value="">Semua Divisi</option>
                @foreach($divisions as $division)
                    <option value="{{ $division->id }}" {{ request('division_id') == $division->id ? 'selected' : '' }}>
                        {{ $division->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="flex gap-2">
            <input type="date" name="date_from" value="{{ request('date_from') }}"
                   class="flex-1 border border-gray-200 rounded-lg px-3 py-2 text-sm bg-white focus:outline-none">
            <input type="date" name="date_to" value="{{ request('date_to') }}"
                   class="flex-1 border border-gray-200 rounded-lg px-3 py-2 text-sm bg-white focus:outline-none">
        </div>

        <div class="flex gap-2">
            <button type="submit" class="flex-1 bg-blue-600 text-white px-4 py-2 rounded-lg text-sm hover:bg-blue-700">
                <i class="fas fa-search mr-1"></i> Cari
            </button>
            @if(request()->hasAny(['search', 'status', 'division_id', 'date_from', 'date_to']))
                <a href="{{ route('stock-out.approval') }}"
                   class="flex-1 text-center bg-gray-100 text-gray-600 px-4 py-2 rounded-lg text-sm hover:bg-gray-200">
                    <i class="fas fa-times mr-1"></i> Reset
                </a>
            @endif
        </div>
    </form>

    <!-- Pending List — Card Style -->
    @php $pendingItems = $stockOuts->where('status', 'pending'); @endphp
    @if($pendingItems->count() > 0 && !request()->hasAny(['search', 'status', 'division_id', 'date_from', 'date_to']))
    <div class="space-y-3">
        <h3 class="text-sm font-semibold text-gray-700 flex items-center gap-2">
            <span class="w-2 h-2 bg-yellow-500 rounded-full animate-pulse"></span>
            Menunggu Approval ({{ $pendingItems->count() }})
        </h3>

        @foreach($pendingItems as $stockOut)
        <div class="bg-white border border-yellow-200 rounded-xl shadow-sm overflow-hidden"
             x-data="{ showReject: false, showDetail: false }">

            <!-- Card Header -->
            <div class="p-4 border-b border-yellow-100 bg-yellow-50/50">

                {{-- Info transaksi --}}
                <div class="flex items-start gap-3">
                    <div class="w-9 h-9 bg-yellow-100 rounded-xl flex items-center justify-center shrink-0">
                        <i class="fas fa-box text-yellow-600 text-sm"></i>
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="font-mono text-xs bg-white border border-yellow-200 text-yellow-700 px-2 py-0.5 rounded">
                                {{ $stockOut->reference_number }}
                            </span>
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 bg-yellow-100 text-yellow-700 rounded-full text-xs font-medium">
                                <span class="w-1.5 h-1.5 bg-yellow-500 rounded-full animate-pulse"></span>
                                Pending
                            </span>
                        </div>
                        <div class="mt-1.5 space-y-0.5 text-xs text-gray-500">
                            <div class="flex items-center gap-1">
                                <i class="fas fa-user w-3 text-center"></i>
                                <span>{{ $stockOut->customer->name }}</span>
                            </div>
                            <div class="flex items-center gap-1">
                                <i class="fas fa-user-edit w-3 text-center"></i>
                                <span>
                                    {{ $stockOut->creator->name }}
                                    @if($stockOut->creator->division)
                                        <span class="text-blue-500">({{ $stockOut->creator->division->name }})</span>
                                    @endif
                                </span>
                            </div>
                            <div class="flex items-center gap-3">
                                <span class="flex items-center gap-1">
                                    <i class="fas fa-calendar w-3 text-center"></i>
                                    {{ $stockOut->date->format('d/m/Y') }}
                                </span>
                                <span class="flex items-center gap-1">
                                    <i class="fas fa-clock w-3 text-center"></i>
                                    {{ $stockOut->created_at->diffForHumans() }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Action Buttons --}}
                <div class="flex gap-2 mt-3">
                    <button @click="showDetail = !showDetail"
                            class="flex-1 text-center text-xs text-gray-500 hover:text-gray-700 px-3 py-2 border border-gray-200 rounded-lg hover:bg-gray-50">
                        <i class="fas fa-eye mr-1"></i>
                        <span x-text="showDetail ? 'Sembunyikan' : 'Lihat Detail'"></span>
                    </button>
                    <form action="{{ route('stock-out.approve', $stockOut) }}" method="POST"
                          class="flex-1"
                          onsubmit="return confirm('Approve transaksi {{ $stockOut->reference_number }}?\n\nStok barang akan langsung berkurang.')">
                        @csrf
                        <button type="submit"
                                class="w-full flex items-center justify-center gap-1.5 px-3 py-2 bg-green-600 text-white rounded-lg text-xs font-medium hover:bg-green-700">
                            <i class="fas fa-check"></i> Approve
                        </button>
                    </form>
                    <button @click="showReject = true"
                            class="flex-1 flex items-center justify-center gap-1.5 px-3 py-2 bg-red-500 text-white rounded-lg text-xs font-medium hover:bg-red-600">
                        <i class="fas fa-times"></i> Reject
                    </button>
                </div>
            </div>

            <!-- Detail Barang (collapsible) -->
            <div x-show="showDetail" style="display:none;">
                <div class="p-4 space-y-3">
                    @foreach($stockOut->items as $outItem)
                    <div class="bg-gray-50 rounded-lg p-3 text-sm">
                        <div class="flex items-start justify-between gap-2">
                            <div class="flex-1 min-w-0">
                                <p class="font-medium text-gray-800 truncate">{{ $outItem->item->name }}</p>
                                <p class="text-xs text-gray-400 font-mono">{{ $outItem->item->code }}</p>
                            </div>
                            <span class="px-2 py-0.5 bg-blue-50 text-blue-700 rounded text-xs shrink-0">
                                {{ $outItem->item->division->name }}
                            </span>
                        </div>
                        <div class="mt-2 grid grid-cols-2 gap-2 text-xs">
                            <div class="bg-white rounded p-2 text-center">
                                <p class="text-gray-400 mb-0.5">Diminta</p>
                                <p class="font-bold text-orange-600">
                                    {{ number_format($outItem->quantity) }} {{ $outItem->item->unit }}
                                </p>
                            </div>
                            <div class="bg-white rounded p-2 text-center">
                                <p class="text-gray-400 mb-0.5">Tersedia</p>
                                <p class="font-bold {{ $outItem->item->stock < $outItem->quantity ? 'text-red-600' : 'text-green-600' }}">
                                    {{ number_format($outItem->item->stock) }} {{ $outItem->item->unit }}
                                </p>
                            </div>
                        </div>
                        <div class="mt-2 text-center">
                            @if($outItem->item->stock >= $outItem->quantity)
                                <span class="px-3 py-0.5 bg-green-50 text-green-700 rounded-full text-xs font-medium">
                                    <i class="fas fa-check mr-0.5"></i> Stok Cukup
                                </span>
                            @else
                                <span class="px-3 py-0.5 bg-red-50 text-red-700 rounded-full text-xs font-medium">
                                    <i class="fas fa-exclamation-triangle mr-0.5"></i> Stok Kurang
                                </span>
                            @endif
                        </div>
                    </div>
                    @endforeach

                    @if($stockOut->notes)
                    <div class="p-3 bg-blue-50 rounded-lg text-xs text-blue-700">
                        <i class="fas fa-sticky-note mr-1"></i>
                        <span class="font-medium">Keterangan:</span> {{ $stockOut->notes }}
                    </div>
                    @endif
                </div>
            </div>

            <!-- Modal Reject -->
            <div x-show="showReject" x-cloak
                 class="fixed inset-0 bg-black/50 flex items-end sm:items-center justify-center z-50 p-0 sm:p-4"
                 @click.self="showReject = false">
                <div class="bg-white rounded-t-2xl sm:rounded-2xl shadow-xl w-full sm:max-w-md p-5" @click.stop>
                    <div class="flex items-center gap-3 mb-4">
                        <div class="w-9 h-9 bg-red-100 rounded-xl flex items-center justify-center shrink-0">
                            <i class="fas fa-times text-red-500"></i>
                        </div>
                        <div>
                            <h3 class="text-base font-semibold text-gray-800">Tolak Transaksi</h3>
                            <p class="text-xs text-gray-400 font-mono">{{ $stockOut->reference_number }}</p>
                        </div>
                    </div>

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
                            <span class="text-gray-400">Total Item</span>
                            <span class="font-medium text-gray-700">{{ $stockOut->items->count() }} barang</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-400">Dibuat Oleh</span>
                            <span class="font-medium text-gray-700">{{ $stockOut->creator->name }}</span>
                        </div>
                    </div>

                    <form action="{{ route('stock-out.reject', $stockOut) }}" method="POST">
                        @csrf
                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 mb-1.5">
                                Alasan Penolakan <span class="text-red-500">*</span>
                            </label>
                            <textarea name="notes" rows="3" required minlength="5"
                                      placeholder="Tuliskan alasan penolakan..."
                                      class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-red-500 focus:outline-none resize-none"></textarea>
                        </div>
                        <div class="flex gap-3">
                            <button type="button" @click="showReject = false"
                                    class="flex-1 px-4 py-2.5 border border-gray-200 rounded-lg text-sm hover:bg-gray-50">
                                Batal
                            </button>
                            <button type="submit"
                                    class="flex-1 px-4 py-2.5 bg-red-500 text-white rounded-lg text-sm hover:bg-red-600 flex items-center justify-center gap-2">
                                <i class="fas fa-times"></i> Tolak
                            </button>
                        </div>
                    </form>
                </div>
            </div>

        </div>
        @endforeach
    </div>
    @endif

    <!-- Riwayat Transaksi — Card di Mobile, Table di Desktop -->
    <div>
        <h3 class="text-sm font-semibold text-gray-700 mb-3">
            Riwayat Semua Transaksi
            <span class="text-gray-400 font-normal text-xs ml-1">({{ $stockOuts->total() }} total)</span>
        </h3>

        {{-- Mobile: Card layout --}}
        <div class="block sm:hidden space-y-3">
            @forelse($stockOuts as $stockOut)
            <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-4 space-y-3">
                {{-- Header --}}
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <span class="font-mono text-xs bg-gray-100 text-gray-700 px-2 py-0.5 rounded">
                            {{ $stockOut->reference_number }}
                        </span>
                        <p class="text-xs text-gray-400 mt-1">{{ $stockOut->date->format('d/m/Y') }}</p>
                    </div>
                    @if($stockOut->status === 'pending')
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 bg-yellow-50 text-yellow-700 border border-yellow-200 rounded-full text-xs font-medium shrink-0">
                            <span class="w-1.5 h-1.5 bg-yellow-500 rounded-full animate-pulse"></span> Pending
                        </span>
                    @elseif($stockOut->status === 'approved')
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 bg-green-50 text-green-700 border border-green-200 rounded-full text-xs font-medium shrink-0">
                            <i class="fas fa-check text-xs"></i> Approved
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 bg-red-50 text-red-700 border border-red-200 rounded-full text-xs font-medium shrink-0">
                            <i class="fas fa-times text-xs"></i> Rejected
                        </span>
                    @endif
                </div>

                {{-- Info --}}
                <div class="text-xs space-y-1 text-gray-600">
                    <div class="flex gap-1">
                        <span class="text-gray-400 w-20 shrink-0">Customer</span>
                        <span class="font-medium">{{ $stockOut->customer->name }}</span>
                    </div>
                    <div class="flex gap-1">
                        <span class="text-gray-400 w-20 shrink-0">Dibuat</span>
                        <span>{{ $stockOut->creator->name }}
                            @if($stockOut->creator->division)
                                <span class="text-blue-500">({{ $stockOut->creator->division->name }})</span>
                            @endif
                        </span>
                    </div>
                    @if($stockOut->approver)
                    <div class="flex gap-1">
                        <span class="text-gray-400 w-20 shrink-0">Approved By</span>
                        <span>{{ $stockOut->approver->name }}</span>
                    </div>
                    @endif
                    @if($stockOut->approved_at)
                    <div class="flex gap-1">
                        <span class="text-gray-400 w-20 shrink-0">Approved At</span>
                        <span>{{ $stockOut->approved_at->format('d/m/Y H:i') }}</span>
                    </div>
                    @endif
                </div>

                {{-- Barang --}}
                <div class="border-t border-gray-50 pt-2 space-y-1">
                    @foreach($stockOut->items as $outItem)
                    <div class="flex items-center gap-1.5 text-xs">
                        <span class="w-1.5 h-1.5 rounded-full bg-orange-400 shrink-0"></span>
                        <span class="text-gray-700 truncate">{{ $outItem->item->name }}</span>
                        <span class="text-orange-600 font-medium shrink-0">× {{ $outItem->quantity }} {{ $outItem->item->unit }}</span>
                    </div>
                    @endforeach
                </div>

                {{-- Catatan --}}
                @if($stockOut->approval_notes)
                <div class="text-xs {{ $stockOut->status === 'rejected' ? 'text-red-500' : 'text-gray-400' }} border-t border-gray-50 pt-2">
                    <i class="fas fa-comment-alt mr-1"></i>{{ $stockOut->approval_notes }}
                </div>
                @endif
            </div>
            @empty
            <div class="text-center py-12 text-gray-400">
                <i class="fas fa-clipboard-check text-4xl mb-3 block text-gray-200"></i>
                <p>Tidak ada data transaksi</p>
            </div>
            @endforelse
        </div>

        {{-- Desktop: Table layout --}}
        <div class="hidden sm:block bg-white rounded-xl border border-gray-100 shadow-sm overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 border-b border-gray-200">
                    <tr>
                        <th class="text-left px-4 py-3 text-gray-600 font-medium whitespace-nowrap">No. Referensi</th>
                        <th class="text-left px-4 py-3 text-gray-600 font-medium whitespace-nowrap">Tanggal</th>
                        <th class="text-left px-4 py-3 text-gray-600 font-medium whitespace-nowrap">Customer</th>
                        <th class="text-left px-4 py-3 text-gray-600 font-medium whitespace-nowrap">Dibuat Oleh</th>
                        <th class="text-left px-4 py-3 text-gray-600 font-medium whitespace-nowrap">Barang</th>
                        <th class="text-center px-4 py-3 text-gray-600 font-medium whitespace-nowrap">Status</th>
                        <th class="text-left px-4 py-3 text-gray-600 font-medium whitespace-nowrap">Approved By</th>
                        <th class="text-left px-4 py-3 text-gray-600 font-medium whitespace-nowrap">Approved At</th>
                        <th class="text-left px-4 py-3 text-gray-600 font-medium whitespace-nowrap">Catatan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse($stockOuts as $stockOut)
                    <tr class="hover:bg-gray-50 transition-colors">
                        <td class="px-4 py-3">
                            <span class="font-mono text-xs bg-gray-100 text-gray-700 px-2 py-1 rounded">
                                {{ $stockOut->reference_number }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-gray-600 whitespace-nowrap">
                            {{ $stockOut->date->format('d/m/Y') }}
                        </td>
                        <td class="px-4 py-3">
                            <div class="font-medium text-gray-800">{{ $stockOut->customer->name }}</div>
                            @if($stockOut->customer->department)
                                <div class="text-xs text-gray-400">{{ $stockOut->customer->department }}</div>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <div class="text-gray-700">{{ $stockOut->creator->name }}</div>
                            @if($stockOut->creator->division)
                                <div class="text-xs text-blue-500">{{ $stockOut->creator->division->name }}</div>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            @foreach($stockOut->items as $outItem)
                                <div class="flex items-center gap-1.5 text-xs">
                                    <span class="w-1.5 h-1.5 rounded-full bg-orange-400 shrink-0"></span>
                                    <span class="text-gray-700">{{ $outItem->item->name }}</span>
                                    <span class="text-orange-600 font-medium whitespace-nowrap">
                                        × {{ $outItem->quantity }} {{ $outItem->item->unit }}
                                    </span>
                                </div>
                            @endforeach
                        </td>
                        <td class="px-4 py-3 text-center whitespace-nowrap">
                            @if($stockOut->status === 'pending')
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-yellow-50 text-yellow-700 border border-yellow-200 rounded-full text-xs font-medium">
                                    <span class="w-1.5 h-1.5 bg-yellow-500 rounded-full animate-pulse"></span> Pending
                                </span>
                            @elseif($stockOut->status === 'approved')
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-green-50 text-green-700 border border-green-200 rounded-full text-xs font-medium">
                                    <i class="fas fa-check text-xs"></i> Approved
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-red-50 text-red-700 border border-red-200 rounded-full text-xs font-medium">
                                    <i class="fas fa-times text-xs"></i> Rejected
                                </span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-gray-600 text-sm whitespace-nowrap">
                            {{ $stockOut->approver?->name ?? '-' }}
                        </td>
                        <td class="px-4 py-3 text-gray-500 text-xs whitespace-nowrap">
                            {{ $stockOut->approved_at?->format('d/m/Y H:i') ?? '-' }}
                        </td>
                        <td class="px-4 py-3 text-xs max-w-xs">
                            <div class="truncate {{ $stockOut->status === 'rejected' ? 'text-red-500' : 'text-gray-500' }}">
                                {{ $stockOut->approval_notes ?? '-' }}
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="9" class="text-center py-12 text-gray-400">
                            <i class="fas fa-clipboard-check text-4xl mb-3 block text-gray-200"></i>
                            <p>Tidak ada data transaksi</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $stockOuts->links() }}</div>
    </div>

</div>
@endsection