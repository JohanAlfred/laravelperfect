<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Item extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'sku',
        'category',
        'cost_price',
        'selling_price',
        'min_stock',
        'is_active',
    ];

    protected $casts = [
        'cost_price' => 'decimal:2',
        'selling_price' => 'decimal:2',
        'min_stock' => 'integer',
        'is_active' => 'boolean',
    ];

    public function grnItems(): HasMany
    {
        return $this->hasMany(GrnItem::class);
    }

    public function saleItems(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    public function getCurrentStockAttribute(): float
    {
        $purchased = $this->grnItems()->sum('remaining_qty');
        $sold = $this->saleItems()->sum('quantity');
        return (float) ($purchased - $sold);
    }
}