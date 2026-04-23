<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sale extends Model
{
    use HasFactory;

    protected $fillable = [
        'invoice_number',
        'customer_id',
        'sale_date',
        'subtotal',
        'discount_type',
        'discount_value',
        'discount_amount',
        'total_amount',
        'paid_amount',
        'balance_amount',
        'payment_status',
        'payment_type',
        'remarks',
        'created_by',
    ];

    protected $casts = [
        'sale_date' => 'date',
        'subtotal' => 'decimal:2',
        'discount_value' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'balance_amount' => 'decimal:2',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function saleItems(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class, 'sale_id');
    }

    public function editedSalesLogs(): HasMany
    {
        return $this->hasMany(EditedSalesLog::class);
    }

    public static function generateInvoiceNumber(): string
    {
        $lastSale = self::orderBy('id', 'desc')->first();
        $number = $lastSale ? (int) substr($lastSale->invoice_number, 3) + 1 : 1;
        return 'INV' . str_pad($number, 5, '0', STR_PAD_LEFT);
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

    public function calculateTotals(): void
    {
        $subtotal = $this->saleItems->sum('total_price');
        $this->subtotal = $subtotal;

        if ($this->discount_type === 'percentage') {
            $this->discount_amount = $subtotal * ($this->discount_value / 100);
        } elseif ($this->discount_type === 'fixed') {
            $this->discount_amount = $this->discount_value;
        } else {
            $this->discount_amount = 0;
        }

        $this->total_amount = $subtotal - $this->discount_amount;
        $this->balance_amount = $this->total_amount - $this->paid_amount;
        $this->save();
    }
}