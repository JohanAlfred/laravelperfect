<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Supplier extends Model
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

    public function grns(): HasMany
    {
        return $this->hasMany(Grn::class);
    }

    public function supplierPayments(): HasMany
    {
        return $this->hasMany(SupplierPayment::class);
    }

    public function getBalanceAttribute(): float
    {
        $unpaidGrns = $this->grns()->where('payment_status', '!=', 'paid')->sum('balance_amount');
        $totalPaid = $this->supplierPayments()->sum('amount');
        return (float) ($unpaidGrns - $totalPaid);
    }

    public function getTotalPayableAttribute(): float
    {
        return (float) $this->grns()->where('payment_status', '!=', 'paid')->sum('balance_amount');
    }
}