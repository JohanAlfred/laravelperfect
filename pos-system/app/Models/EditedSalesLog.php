<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EditedSalesLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'sale_id',
        'old_total',
        'new_total',
        'changes',
        'old_data',
        'new_data',
        'edited_by',
    ];

    protected $casts = [
        'old_total' => 'decimal:2',
        'new_total' => 'decimal:2',
    ];

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'edited_by');
    }
}