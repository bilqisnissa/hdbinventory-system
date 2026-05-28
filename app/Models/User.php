<?php
namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class User extends Authenticatable
{
    use Notifiable, HasRoles;

    protected $fillable = ['name', 'email', 'password', 'division_id', 'phone'];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = ['email_verified_at' => 'datetime', 'password' => 'hashed'];

    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }

    public function stockIns(): HasMany
    {
        return $this->hasMany(StockIn::class, 'created_by');
    }

    public function stockOuts(): HasMany
    {
        return $this->hasMany(StockOut::class, 'created_by');
    }

    public function approvedStockOuts(): HasMany
    {
        return $this->hasMany(StockOut::class, 'approved_by');
    }
}