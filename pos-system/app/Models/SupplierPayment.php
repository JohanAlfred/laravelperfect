<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SupplierPayment extends Model
{
    use HasFactory;

    protected $fillable = [
        'payment_number',
        'supplier_id',
        'payment_date',
        'amount',
        'payment_method',
        'remarks',
        'created_by',
    ];

    protected $casts = [
        'payment_date' => 'date',
        'amount' => 'decimal:2',
    ];

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(SupplierPaymentAllocation::class);
    }

    public function cheques(): HasMany
    {
        return $this->hasMany(Cheque::class, 'supplier_payment_id');
    }

    public static function generatePaymentNumber(): string
    {
        $lastPayment = self::orderBy('id', 'desc')->first();
        $number = $lastPayment ? (int) substr($lastPayment->payment_number, 4) + 1 : 1;
        return 'SPay' . str_pad($number, 5, '0', STR_PAD_LEFT);
    }
}