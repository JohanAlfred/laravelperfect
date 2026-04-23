<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Expense extends Model
{
    use HasFactory;

    protected $fillable = [
        'expense_number',
        'category_id',
        'expense_date',
        'amount',
        'payment_method',
        'description',
        'created_by',
    ];

    protected $casts = [
        'expense_date' => 'date',
        'amount' => 'decimal:2',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(ExpenseCategory::class, 'category_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public static function generateExpenseNumber(): string
    {
        $lastExpense = self::orderBy('id', 'desc')->first();
        $number = $lastExpense ? (int) substr($lastExpense->expense_number, 3) + 1 : 1;
        return 'EXP' . str_pad($number, 5, '0', STR_PAD_LEFT);
    }
}