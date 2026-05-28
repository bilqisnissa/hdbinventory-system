<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockOut extends Model
{
    protected $fillable = [
        'reference_number',
        'customer_id',
        'created_by',
        'approved_by',
        'status',
        'approved_at',
        'approval_notes',
        'date',
        'notes',
        'webhook_notification_id',
        'usage_type',
        'renter_name',
        'rental_return_date',
        'is_returned',
        'returned_at'
    ];

    protected $casts = [
        'date'              => 'date',
        'approved_at'       => 'datetime',
        'rental_return_date' => 'date',
        'returned_at'       => 'datetime',
        'is_returned'       => 'boolean',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(StockOutItem::class);
    }

    public static function generateReferenceNumber(): string
    {
        $prefix = 'SO-' . date('Ymd');
        $last = static::where('reference_number', 'like', $prefix . '%')
            ->orderByDesc('id')->first();
        $seq = $last ? (int) substr($last->reference_number, -4) + 1 : 1;
        return $prefix . '-' . str_pad($seq, 4, '0', STR_PAD_LEFT);
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }
    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }
    public function isRejected(): bool
    {
        return $this->status === 'rejected';
    }
}
