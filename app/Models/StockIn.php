<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockIn extends Model
{
    protected $fillable = [
        'reference_number',
        'item_id',
        'supplier_id',
        'created_by',
        'quantity',
        'stock_before',
        'stock_after',
        'date',
        'notes',
        'item_condition'
    ];

    protected $casts = [
        'date' => 'date',
    ];

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // Auto-generate reference number
    public static function generateReferenceNumber(): string
    {
        $prefix = 'SI-' . date('Ymd');
        $last = static::where('reference_number', 'like', $prefix . '%')
            ->orderByDesc('id')->first();
        $seq = $last ? (int) substr($last->reference_number, -4) + 1 : 1;
        return $prefix . '-' . str_pad($seq, 4, '0', STR_PAD_LEFT);
    }
}
