<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SaleItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'sale_id',
        'item_id',
        'quantity',
        'unit_price',
        'discount_type',
        'discount_value',
        'discount_amount',
        'total_price',
    ];

    protected $casts = [
        'quantity' => 'decimal:3',
        'unit_price' => 'decimal:2',
        'discount_value' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'total_price' => 'decimal:2',
    ];

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function grnReferences(): HasMany
    {
        return $this->hasMany(SaleItemGrnReference::class, 'sale_item_id');
    }

    public function calculateTotal(): void
    {
        $this->discount_amount = 0;
        
        if ($this->discount_type === 'percentage') {
            $lineTotal = $this->quantity * $this->unit_price;
            $this->discount_amount = $lineTotal * ($this->discount_value / 100);
        } elseif ($this->discount_type === 'fixed') {
            $this->discount_amount = $this->discount_value;
        }

        $this->total_price = ($this->quantity * $this->unit_price) - $this->discount_amount;
        $this->save();
    }
}