<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'address',
        'opening_balance',
        'is_active',
    ];

    protected $casts = [
        'opening_balance' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function getBalanceAttribute(): float
    {
        $unpaidSales = $this->sales()->where('payment_status', '!=', 'paid')->sum('balance_amount');
        $totalPaid = $this->payments()->sum('amount');
        return (float) ($unpaidSales - $totalPaid);
    }

    public function getTotalReceivableAttribute(): float
    {
        return (float) $this->sales()->where('payment_status', '!=', 'paid')->sum('balance_amount');
    }
}