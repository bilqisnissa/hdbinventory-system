<?php
namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class CustomerController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:crud-customers')->except(['index']);
    }

    public function index(Request $request)
    {
        $customers = Customer::withTrashed()
            ->when($request->search, fn($q) =>
                $q->where(fn($q2) =>
                    $q2->where('name', 'like', "%{$request->search}%")
                       ->orWhere('code', 'like', "%{$request->search}%")
                       ->orWhere('department', 'like', "%{$request->search}%")
                )
            )
            ->when(!$request->show_deleted, fn($q) => $q->whereNull('deleted_at'))
            ->orderBy('name')
            ->paginate(20)->withQueryString();

        return view('customers.index', compact('customers'));
    }

    public function create()
    {
        return view('customers.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'code'       => 'required|string|max:50|unique:customers,code',
            'name'       => 'required|string|max:255',
            'phone'      => 'nullable|string|max:20',
            'email'      => 'nullable|email|max:255',
            'address'    => 'nullable|string',
            'department' => 'nullable|string|max:255',
            'is_active'  => 'boolean',
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);

        Customer::create($validated);

        return redirect()->route('customers.index')
            ->with('success', 'Customer berhasil ditambahkan.');
    }

    public function edit(Customer $customer)
    {
        return view('customers.edit', compact('customer'));
    }

    public function update(Request $request, Customer $customer)
    {
        $validated = $request->validate([
            'code'       => 'required|string|max:50|unique:customers,code,' . $customer->id,
            'name'       => 'required|string|max:255',
            'phone'      => 'nullable|string|max:20',
            'email'      => 'nullable|email|max:255',
            'address'    => 'nullable|string',
            'department' => 'nullable|string|max:255',
            'is_active'  => 'boolean',
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);

        $customer->update($validated);

        return redirect()->route('customers.index')
            ->with('success', 'Customer berhasil diperbarui.');
    }

    public function destroy(Customer $customer)
    {
        // Cek apakah customer masih dipakai di stock out
        if ($customer->stockOuts()->exists()) {
            return back()->withErrors([
                'msg' => 'Customer tidak bisa dihapus karena masih memiliki riwayat transaksi stok keluar.'
            ]);
        }

        $customer->delete();

        return redirect()->route('customers.index')
            ->with('success', 'Customer berhasil dihapus.');
    }
}