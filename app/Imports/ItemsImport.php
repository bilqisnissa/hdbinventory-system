<?php
namespace App\Imports;

use App\Models\Item;
use App\Models\Supplier;
use App\Models\Division;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;
use Maatwebsite\Excel\Concerns\SkipsErrors;
use Maatwebsite\Excel\Concerns\SkipsOnError;

class ItemsImport implements ToModel, WithHeadingRow, WithValidation, SkipsOnError
{
    use SkipsErrors;

    public function model(array $row): ?Item
    {
        // Cari atau buat supplier berdasarkan nama
        $supplier = null;
        if (!empty($row['supplier'])) {
            $supplier = Supplier::firstOrCreate(
                ['name' => trim($row['supplier'])],
                ['code' => 'SUP-' . strtoupper(substr(trim($row['supplier']), 0, 6)) . rand(100, 999)]
            );
        }

        // Cari division berdasarkan nama
        $division = Division::where('name', 'like', "%{$row['divisi']}%")->first();
        if (!$division) {
            $division = Division::first(); // fallback ke divisi pertama
        }

        return new Item([
            'code'          => trim($row['kode_barang']),
            'name'          => trim($row['nama_barang']),
            'stock'         => (int) ($row['stok'] ?? 0),
            'minimum_stock' => (int) ($row['minimum_stock'] ?? 0),
            'unit'          => trim($row['satuan'] ?? 'pcs'),
            'supplier_id'   => $supplier?->id,
            'division_id'   => $division->id,
        ]);
    }

    public function rules(): array
    {
        return [
            'kode_barang' => 'required|string',
            'nama_barang' => 'required|string',
            'stok'        => 'nullable|numeric|min:0',
            'divisi'      => 'required|string',
        ];
    }

    public function customValidationMessages(): array
    {
        return [
            'kode_barang.required' => 'Kolom kode_barang wajib diisi.',
            'nama_barang.required' => 'Kolom nama_barang wajib diisi.',
        ];
    }
}