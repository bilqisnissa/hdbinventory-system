@extends('layouts.app')
@section('page-title', 'Manajemen Customer')

@section('content')
<div class="space-y-4 mt-2" x-data="{ showModal: false, editCustomer: null, mode: 'create' }">

    <!-- Header + Search -->
    <div class="flex flex-col sm:flex-row gap-3">
        <form method="GET" action="{{ route('customers.index') }}" class="flex gap-2 flex-1">
            <input type="text" name="search" value="{{ request('search') }}"
                   placeholder="Cari nama, kode, atau departemen..."
                   class="flex-1 border border-gray-200 rounded-lg px-4 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none bg-white">
            <button class="bg-blue-600 text-white px-4 py-2 rounded-lg text-sm hover:bg-blue-700">
                <i class="fas fa-search"></i>
            </button>
            @if(request('search'))
                <a href="{{ route('customers.index') }}"
                   class="bg-gray-100 text-gray-600 px-4 py-2 rounded-lg text-sm hover:bg-gray-200">
                    Reset
                </a>
            @endif
        </form>

        @can('crud-customers')
        <button @click="showModal = true; mode = 'create'; editCustomer = null"
                class="flex items-center gap-2 bg-blue-600 text-white px-4 py-2 rounded-lg text-sm hover:bg-blue-700 whitespace-nowrap">
            <i class="fas fa-plus"></i> Tambah Customer
        </button>
        @endcan
    </div>

    <!-- Table -->
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 border-b border-gray-200">
                <tr>
                    <th class="text-left px-4 py-3 text-gray-600 font-medium">Kode</th>
                    <th class="text-left px-4 py-3 text-gray-600 font-medium">Nama Customer</th>
                    <th class="text-left px-4 py-3 text-gray-600 font-medium">Departemen</th>
                    <th class="text-left px-4 py-3 text-gray-600 font-medium">Telepon</th>
                    <th class="text-left px-4 py-3 text-gray-600 font-medium">Email</th>
                    <th class="text-center px-4 py-3 text-gray-600 font-medium">Status</th>
                    @can('crud-customers')
                    <th class="text-center px-4 py-3 text-gray-600 font-medium">Aksi</th>
                    @endcan
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                @forelse($customers as $customer)
                <tr class="hover:bg-gray-50 transition-colors">
                    <td class="px-4 py-3 font-mono text-xs text-gray-600">{{ $customer->code }}</td>
                    <td class="px-4 py-3">
                        <div class="font-medium text-gray-800">{{ $customer->name }}</div>
                        @if($customer->address)
                            <div class="text-xs text-gray-400 truncate max-w-xs">{{ $customer->address }}</div>
                        @endif
                    </td>
                    <td class="px-4 py-3">
                        <span class="px-2 py-0.5 bg-purple-50 text-purple-700 rounded text-xs">
                            {{ $customer->department ?? '-' }}
                        </span>
                    </td>
                    <td class="px-4 py-3 text-gray-600">{{ $customer->phone ?? '-' }}</td>
                    <td class="px-4 py-3 text-gray-600">{{ $customer->email ?? '-' }}</td>
                    <td class="px-4 py-3 text-center">
                        @if($customer->is_active)
                            <span class="px-2.5 py-1 bg-green-50 text-green-700 border border-green-200 rounded-full text-xs">Aktif</span>
                        @else
                            <span class="px-2.5 py-1 bg-gray-50 text-gray-500 border border-gray-200 rounded-full text-xs">Nonaktif</span>
                        @endif
                    </td>
                    @can('crud-customers')
                    <td class="px-4 py-3 text-center">
                        <div class="flex items-center justify-center gap-2">
                            <button @click="editCustomer = {{ $customer->toJson() }}; mode = 'edit'; showModal = true"
                                    class="text-blue-500 hover:text-blue-700 text-xs px-2 py-1 rounded hover:bg-blue-50">
                                <i class="fas fa-edit"></i>
                            </button>
                            <form action="{{ route('customers.destroy', $customer) }}" method="POST"
                                  onsubmit="return confirm('Hapus customer {{ $customer->name }}?')">
                                @csrf @method('DELETE')
                                <button class="text-red-500 hover:text-red-700 text-xs px-2 py-1 rounded hover:bg-red-50">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                        </div>
                    </td>
                    @endcan
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="text-center py-12 text-gray-400">
                        <i class="fas fa-users text-4xl mb-3 block text-gray-300"></i>
                        Belum ada data customer
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <div>{{ $customers->links() }}</div>

    <!-- Modal Create/Edit -->
    <div x-show="showModal" x-cloak
         class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4"
         @click.self="showModal = false">
        <div class="bg-white rounded-2xl shadow-xl w-full max-w-lg">
            <div class="flex items-center justify-between p-6 border-b">
                <h2 class="text-lg font-semibold" x-text="mode === 'create' ? 'Tambah Customer' : 'Edit Customer'"></h2>
                <button @click="showModal = false" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form :action="mode === 'create' ? '{{ route('customers.store') }}' : `/customers/${editCustomer?.id}`"
                  method="POST" class="p-6 space-y-4">
                @csrf
                <input type="hidden" name="_method" :value="mode === 'edit' ? 'PUT' : 'POST'">

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Kode *</label>
                        <input type="text" name="code" :value="editCustomer?.code ?? ''" required
                               class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Nama Customer *</label>
                        <input type="text" name="name" :value="editCustomer?.name ?? ''" required
                               class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Departemen</label>
                        <input type="text" name="department" :value="editCustomer?.department ?? ''"
                               class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Telepon</label>
                        <input type="text" name="phone" :value="editCustomer?.phone ?? ''"
                               class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                        <input type="email" name="email" :value="editCustomer?.email ?? ''"
                               class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Alamat</label>
                        <textarea name="address" rows="2"
                                  class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none resize-none"
                                  x-text="editCustomer?.address ?? ''"></textarea>
                    </div>
                    <div class="col-span-2">
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" name="is_active" value="1" class="rounded"
                                   :checked="editCustomer ? editCustomer.is_active : true">
                            <span class="text-sm text-gray-700">Customer Aktif</span>
                        </label>
                    </div>
                </div>

                <div class="flex justify-end gap-3 pt-2">
                    <button type="button" @click="showModal = false"
                            class="px-5 py-2 border border-gray-200 rounded-lg text-sm hover:bg-gray-50">
                        Batal
                    </button>
                    <button type="submit"
                            class="px-5 py-2 bg-blue-600 text-white rounded-lg text-sm hover:bg-blue-700">
                        <span x-text="mode === 'create' ? 'Simpan' : 'Update'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection