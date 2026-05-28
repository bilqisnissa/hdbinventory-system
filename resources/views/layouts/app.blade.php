<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Inventory System') — {{ config('app.name') }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: { 50:'#eff6ff', 500:'#3b82f6', 600:'#2563eb', 700:'#1d4ed8' }
                    }
                }
            }
        }
    </script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3/dist/cdn.min.js"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6/css/all.min.css">
    @stack('styles')
</head>
<body class="h-full bg-gray-50 font-sans">

<div class="flex h-full" x-data="{ sidebarOpen: true }">

    <!-- Sidebar -->
    <aside class="fixed inset-y-0 left-0 z-50 flex flex-col bg-gray-900 text-white transition-all duration-300"
           :class="sidebarOpen ? 'w-64' : 'w-16'">

        <!-- Logo -->
        <div class="flex items-center gap-3 px-4 py-5 border-b border-gray-700">
            <div class="w-8 h-8 bg-blue-500 rounded-lg flex items-center justify-center shrink-0">
                <i class="fas fa-boxes text-white text-sm"></i>
            </div>
            <span class="font-bold text-lg truncate" x-show="sidebarOpen">Inventory</span>
        </div>

        <!-- Navigation -->
        <nav class="flex-1 overflow-y-auto py-4 space-y-1 px-2">

            <a href="{{ route('dashboard') }}"
               class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm {{ request()->routeIs('dashboard') ? 'bg-blue-600 text-white' : 'text-gray-300 hover:bg-gray-800' }}">
                <i class="fas fa-tachometer-alt w-5 text-center"></i>
                <span x-show="sidebarOpen">Dashboard</span>
            </a>

            @can('crud-items')
            <a href="{{ route('items.index') }}"
               class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm {{ request()->routeIs('items.*') ? 'bg-blue-600 text-white' : 'text-gray-300 hover:bg-gray-800' }}">
                <i class="fas fa-boxes w-5 text-center"></i>
                <span x-show="sidebarOpen">Manajemen Barang</span>
            </a>
            @endcan

            @can('create-stock-in')
            <a href="{{ route('stock-in.index') }}"
               class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm {{ request()->routeIs('stock-in.*') ? 'bg-blue-600 text-white' : 'text-gray-300 hover:bg-gray-800' }}">
                <i class="fas fa-arrow-down w-5 text-center text-green-400"></i>
                <span x-show="sidebarOpen">Stok Masuk</span>
            </a>
            @endcan

            @can('create-stock-out')
            <a href="{{ route('stock-out.index') }}"
               class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm {{ request()->routeIs('stock-out.*') ? 'bg-blue-600 text-white' : 'text-gray-300 hover:bg-gray-800' }}">
                <i class="fas fa-arrow-up w-5 text-center text-red-400"></i>
                <span x-show="sidebarOpen">Stok Keluar</span>
                @php $pending = \App\Models\StockOut::where('status','pending')->count(); @endphp
                @if($pending > 0)
                    <span class="ml-auto bg-red-500 text-white text-xs px-2 py-0.5 rounded-full" x-show="sidebarOpen">{{ $pending }}</span>
                @endif
            </a>
            @endcan

            @can('crud-suppliers')
            <div class="pt-2">
                <p class="px-3 text-xs text-gray-500 uppercase tracking-wider mb-1" x-show="sidebarOpen">Master Data</p>
                <a href="{{ route('suppliers.index') }}"
                   class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm {{ request()->routeIs('suppliers.*') ? 'bg-blue-600 text-white' : 'text-gray-300 hover:bg-gray-800' }}">
                    <i class="fas fa-truck w-5 text-center"></i>
                    <span x-show="sidebarOpen">Supplier</span>
                </a>
                <a href="{{ route('customers.index') }}"
                   class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm {{ request()->routeIs('customers.*') ? 'bg-blue-600 text-white' : 'text-gray-300 hover:bg-gray-800' }}">
                    <i class="fas fa-users w-5 text-center"></i>
                    <span x-show="sidebarOpen">Customer</span>
                </a>
            </div>
            @endcan

            @can('export-report')
            <a href="{{ route('reports.index') }}"
               class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm {{ request()->routeIs('reports.*') ? 'bg-blue-600 text-white' : 'text-gray-300 hover:bg-gray-800' }}">
                <i class="fas fa-chart-bar w-5 text-center"></i>
                <span x-show="sidebarOpen">Laporan</span>
            </a>
            @endcan
        </nav>

        <!-- User info -->
        <div class="p-3 border-t border-gray-700">
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 bg-blue-500 rounded-full flex items-center justify-center shrink-0 text-sm font-bold">
                    {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                </div>
                <div class="truncate" x-show="sidebarOpen">
                    <p class="text-sm font-medium text-white truncate">{{ auth()->user()->name }}</p>
                    <p class="text-xs text-gray-400">{{ auth()->user()->getRoleNames()->first() }}</p>
                </div>
            </div>
            <form action="{{ route('logout') }}" method="POST" class="mt-2" x-show="sidebarOpen">
                @csrf
                <button class="w-full text-left text-xs text-gray-400 hover:text-white px-3 py-1.5 rounded hover:bg-gray-800">
                    <i class="fas fa-sign-out-alt mr-1"></i> Logout
                </button>
            </form>
        </div>
    </aside>

    <!-- Main Content -->
    <div class="flex-1 flex flex-col min-h-screen" :class="sidebarOpen ? 'ml-64' : 'ml-16'">

        <!-- Top Bar -->
        <header class="sticky top-0 z-40 bg-white border-b border-gray-200 flex items-center gap-4 px-6 py-3">
            <button @click="sidebarOpen = !sidebarOpen" class="text-gray-400 hover:text-gray-600">
                <i class="fas fa-bars"></i>
            </button>
            <div class="flex-1">
                <h1 class="text-lg font-semibold text-gray-800">@yield('page-title', 'Dashboard')</h1>
            </div>
            <div class="text-sm text-gray-500">
                {{ auth()->user()->division?->name ?? 'All Division' }}
            </div>
        </header>

        <!-- Flash Messages -->
        <div class="px-6 pt-4">
            @if(session('success'))
                <div class="bg-green-50 border border-green-200 text-green-700 rounded-lg px-4 py-3 mb-4 flex items-center gap-2"
                     x-data x-init="setTimeout(() => $el.remove(), 5000)">
                    <i class="fas fa-check-circle"></i>
                    {{ session('success') }}
                </div>
            @endif
            @if(session('error') || $errors->any())
                <div class="bg-red-50 border border-red-200 text-red-700 rounded-lg px-4 py-3 mb-4">
                    <i class="fas fa-exclamation-circle"></i>
                    {{ session('error') }}
                    @foreach($errors->all() as $error)
                        <p class="text-sm mt-1">{{ $error }}</p>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- Page Content -->
        <main class="flex-1 px-6 pb-6">
            @yield('content')
        </main>
    </div>
</div>

@stack('scripts')
</body>
</html>