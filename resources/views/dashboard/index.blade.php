@extends('layouts.app')
@section('title', 'Dashboard')
@section('page-title', 'Dashboard Inventory')

@section('content')
    <div class="space-y-6 mt-2">

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-500">Total Barang</p>
                        <p class="text-2xl font-bold text-gray-800 mt-1">{{ number_format($totalItems) }}</p>
                    </div>
                    <div class="w-12 h-12 bg-blue-50 rounded-xl flex items-center justify-center">
                        <i class="fas fa-boxes text-blue-500 text-xl"></i>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-500">Total Stok</p>
                        <p class="text-2xl font-bold text-gray-800 mt-1">{{ number_format($totalStock) }}</p>
                    </div>
                    <div class="w-12 h-12 bg-green-50 rounded-xl flex items-center justify-center">
                        <i class="fas fa-cubes text-green-500 text-xl"></i>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-500">Stok Masuk (Bulan Ini)</p>
                        <p class="text-2xl font-bold text-green-600 mt-1">+{{ number_format($stockInThisMonth) }}</p>
                    </div>
                    <div class="w-12 h-12 bg-green-50 rounded-xl flex items-center justify-center">
                        <i class="fas fa-arrow-down text-green-500 text-xl"></i>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-500">Pending Approval</p>
                        <p
                            class="text-2xl font-bold {{ $pendingApprovals > 0 ? 'text-orange-600' : 'text-gray-800' }} mt-1">
                            {{ $pendingApprovals }}
                        </p>
                    </div>
                    <div
                        class="w-12 h-12 {{ $pendingApprovals > 0 ? 'bg-orange-50' : 'bg-gray-50' }} rounded-xl flex items-center justify-center">
                        <i
                            class="fas fa-clock {{ $pendingApprovals > 0 ? 'text-orange-500' : 'text-gray-400' }} text-xl"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

            <div class="lg:col-span-2 bg-white rounded-xl border border-gray-100 shadow-sm p-6">
                <h3 class="text-base font-semibold text-gray-800 mb-4">Pergerakan Stok (6 Bulan Terakhir)</h3>
                <canvas id="stockChart" height="120"></canvas>
            </div>

            <div
                class="bg-white rounded-xl border border-gray-100 shadow-sm p-6 lg:row-span-2 flex flex-col justify-between">
                <div>
                    <h3 class="text-base font-semibold text-gray-800 mb-4 flex items-center gap-2">
                        <span class="w-2 h-2 bg-red-500 rounded-full animate-pulse"></span>
                        Stok Menipis ({{ $lowStockItems }})
                    </h3>
                    @if ($lowStockList->isEmpty())
                        <p class="text-sm text-gray-400 text-center py-8">Semua stok aman ✓</p>
                    @else
                        <div class="space-y-2 max-h-[420px] overflow-y-auto">
                            @foreach ($lowStockList as $item)
                                <div class="flex items-center justify-between py-2 border-b border-gray-50 last:border-0">
                                    <div>
                                        <p class="text-sm font-medium text-gray-700">{{ $item->name }}</p>
                                        <p class="text-xs text-gray-400">{{ $item->division->name }}</p>
                                    </div>
                                    <div class="text-right">
                                        <span class="text-sm font-bold text-red-600">{{ $item->stock }}</span>
                                        <span class="text-xs text-gray-400">/ {{ $item->minimum_stock }}</span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            <div class="lg:col-span-2 bg-white rounded-xl border border-gray-100 shadow-sm p-6">
                <h3 class="text-base font-semibold text-gray-800 mb-4">50 Barang Paling Sering Keluar (Top Outbound)</h3>
                <canvas id="topItemsChart" height="120"></canvas>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            // 1. Script Chart Pergerakan Stok (Bawaan)
            const ctx = document.getElementById('stockChart').getContext('2d');
            new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: {!! json_encode($chartData['labels']) !!},
                    datasets: [{
                            label: 'Stok Masuk',
                            data: {!! json_encode($chartData['stockInData']) !!},
                            backgroundColor: 'rgba(34, 197, 94, 0.7)',
                            borderRadius: 6,
                        },
                        {
                            label: 'Stok Keluar',
                            data: {!! json_encode($chartData['stockOutData']) !!},
                            backgroundColor: 'rgba(239, 68, 68, 0.7)',
                            borderRadius: 6,
                        },
                    ]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: {
                            position: 'top'
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: {
                                color: 'rgba(0,0,0,0.05)'
                            }
                        },
                        x: {
                            grid: {
                                display: false
                            }
                        }
                    }
                }
            });

            // 2. Script Chart Baru: Barang Paling Sering Keluar (Horizontal Bar Chart)
            const ctxTop = document.getElementById('topItemsChart').getContext('2d');
            new Chart(ctxTop, {
                type: 'bar',
                data: {
                    labels: {!! json_encode($topItemsChart['labels'] ?? []) !!}, // Nama-nama barang
                    datasets: [{
                        label: 'Total Qty Keluar',
                        data: {!! json_encode($topItemsChart['data'] ?? []) !!}, // Jumlah kuantitas keluar
                        backgroundColor: 'rgba(59, 130, 246, 0.7)', // Warna biru solid modern khas Tailwind
                        hoverBackgroundColor: 'rgba(29, 78, 216, 0.8)',
                        borderRadius: 6,
                    }]
                },
                options: {
                    indexAxis: 'y', // Mengubah chart menjadi horizontal agar nama barang panjang tidak terpotong
                    responsive: true,
                    plugins: {
                        legend: {
                            display: false
                        } // Sembunyikan legenda karena hanya ada 1 tipe data
                    },
                    scales: {
                        x: {
                            beginAtZero: true,
                            grid: {
                                color: 'rgba(0,0,0,0.05)'
                            }
                        },
                        y: {
                            grid: {
                                display: false
                            }
                        }
                    }
                }
            });
        </script>
    @endpush
@endsection
