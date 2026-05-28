<?php
namespace App\Exports;

use App\Models\StockIn;
use App\Models\StockOut;
use App\Models\Item;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ReportExport implements WithMultipleSheets
{
    public function __construct(
        private ?string $dateFrom = null,
        private ?string $dateTo = null,
        private ?string $type = 'all' // all, stock_in, stock_out, stock
    ) {}

    public function sheets(): array
    {
        $sheets = [];

        if ($this->type === 'all' || $this->type === 'stock') {
            $sheets[] = new StockReportSheet();
        }
        if ($this->type === 'all' || $this->type === 'stock_in') {
            $sheets[] = new StockInReportSheet($this->dateFrom, $this->dateTo);
        }
        if ($this->type === 'all' || $this->type === 'stock_out') {
            $sheets[] = new StockOutReportSheet($this->dateFrom, $this->dateTo);
        }

        return $sheets;
    }
}

class StockReportSheet implements FromCollection, WithHeadings, WithTitle, WithStyles
{
    public function collection()
    {
        return Item::with(['supplier', 'division'])
            ->orderBy('division_id')->orderBy('name')
            ->get()
            ->map(fn($i) => [
                $i->code, $i->name, $i->division->name,
                $i->supplier?->name ?? '-', $i->stock, $i->minimum_stock,
                $i->unit, $i->stock <= $i->minimum_stock ? 'STOK MENIPIS' : 'NORMAL',
            ]);
    }

    public function headings(): array
    {
        return ['Kode', 'Nama Barang', 'Divisi', 'Supplier', 'Stok', 'Min Stock', 'Satuan', 'Status'];
    }

    public function title(): string { return 'Stok Barang'; }

    public function styles(Worksheet $sheet): array
    {
        return [1 => ['font' => ['bold' => true]]];
    }
}

class StockInReportSheet implements FromCollection, WithHeadings, WithTitle
{
    public function __construct(private ?string $from, private ?string $to) {}

    public function collection()
    {
        return StockIn::with(['item', 'supplier', 'creator'])
            ->when($this->from, fn($q) => $q->whereDate('date', '>=', $this->from))
            ->when($this->to, fn($q) => $q->whereDate('date', '<=', $this->to))
            ->orderByDesc('date')->get()
            ->map(fn($s) => [
                $s->reference_number, $s->date->format('d/m/Y'),
                $s->item->code, $s->item->name, $s->quantity, $s->item->unit,
                $s->supplier?->name ?? '-', $s->creator->name, $s->notes ?? '-',
            ]);
    }

    public function headings(): array
    {
        return ['No. Ref', 'Tanggal', 'Kode Barang', 'Nama Barang', 'Qty', 'Satuan', 'Supplier', 'Oleh', 'Keterangan'];
    }

    public function title(): string { return 'Stok Masuk'; }
}

class StockOutReportSheet implements FromCollection, WithHeadings, WithTitle
{
    public function __construct(private ?string $from, private ?string $to) {}

    public function collection()
    {
        return StockOut::with(['customer', 'creator', 'approver', 'items.item'])
            ->when($this->from, fn($q) => $q->whereDate('date', '>=', $this->from))
            ->when($this->to, fn($q) => $q->whereDate('date', '<=', $this->to))
            ->orderByDesc('date')->get()
            ->flatMap(fn($s) => $s->items->map(fn($i) => [
                $s->reference_number, $s->date->format('d/m/Y'),
                $s->customer->name, $i->item->code, $i->item->name,
                $i->quantity, $i->item->unit,
                ucfirst($s->status),
                $s->approver?->name ?? '-',
                $s->approved_at?->format('d/m/Y H:i') ?? '-',
            ]));
    }

    public function headings(): array
    {
        return ['No. Ref', 'Tanggal', 'Customer', 'Kode', 'Nama Barang', 'Qty', 'Satuan', 'Status', 'Approved By', 'Approved At'];
    }

    public function title(): string { return 'Stok Keluar'; }
}