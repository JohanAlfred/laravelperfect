<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Grn extends Model
{
    use HasFactory;

    protected $fillable = [
        'grn_number',
        'supplier_id',
        'grn_date',
        'total_amount',
        'paid_amount',
        'balance_amount',
        'payment_status',
        'remarks',
        'created_by',
    ];

    protected $casts = [
        'grn_date' => 'date',
        'total_amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'balance_amount' => 'decimal:2',
    ];

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function grnItems(): HasMany
    {
        return $this->hasMany(GrnItem::class);
    }

    public function supplierPayments(): HasMany
    {
        return $this->hasMany(SupplierPaymentAllocation::class, 'grn_id');
    }

    public static function generateGrnNumber(): string
    {
        $lastGrn = self::orderBy('id', 'desc')->first();
        $number = $lastGrn ? (int) substr($lastGrn->grn_number, 4) + 1 : 1;
        return 'GRN' . str_pad($number, 5, '0', STR_PAD_LEFT);
    }

    public function updatePaymentStatus(): void
    {
        if ($this->balance_amount <= 0) {
            $this->payment_status = 'paid';
        } elseif ($this->paid_amount > 0) {
            $this->payment_status = 'partial';
        } else {
            $this->payment_status = 'unpaid';
        }
        $this->save();
    }
}