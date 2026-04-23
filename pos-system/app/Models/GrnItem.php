<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GrnItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'grn_id',
        'item_id',
        'quantity',
        'unit_cost',
        'total_cost',
        'remaining_qty',
    ];

    protected $casts = [
        'quantity' => 'decimal:3',
        'unit_cost' => 'decimal:2',
        'total_cost' => 'decimal:2',
        'remaining_qty' => 'decimal:3',
    ];

    public function grn(): BelongsTo
    {
        return $this->belongsTo(Grn::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function saleItemGrnReferences(): HasMany
    {
        return $this->hasMany(SaleItemGrnReference::class, 'grn_item_id');
    }

    public function deductQuantity(float $qty): void
    {
        $this->remaining_qty -= $qty;
        if ($this->remaining_qty < 0) {
            $this->remaining_qty = 0;
        }
        $this->save();
    }

    public function addQuantity(float $qty): void
    {
        $this->remaining_qty += $qty;
        $this->save();
    }
}