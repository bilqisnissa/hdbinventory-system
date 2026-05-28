<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Item extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'code',
        'name',
        'description',
        'image',
        'unit',
        'stock',
        'minimum_stock',
        'price',
        'supplier_id',
        'division_id',
        'location',
        'is_active'
    ];

    protected $casts = [
        'price'   => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function stockIns(): HasMany
    {
        return $this->hasMany(StockIn::class);
    }

    public function stockOutItems(): HasMany
    {
        return $this->hasMany(StockOutItem::class);
    }

    // Accessor: apakah stok di bawah minimum?
    public function getIsLowStockAttribute(): bool
    {
        return $this->stock <= $this->minimum_stock;
    }

    // Tambahkan relasi
    public function images(): HasMany
    {
        return $this->hasMany(ItemImage::class)->orderBy('order');
    }

    public function primaryImage(): HasOne
    {
        return $this->hasOne(ItemImage::class)->where('is_primary', true);
    }

    // Accessor untuk backward compatibility
    public function getMainImageAttribute(): ?string
    {
        return $this->primaryImage?->image_path ?? $this->images()->first()?->image_path ?? $this->image;
    }
}
