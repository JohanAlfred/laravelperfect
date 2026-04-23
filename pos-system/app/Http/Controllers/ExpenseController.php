<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\ExpenseCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ExpenseController extends Controller
{
    public function index(Request $request)
    {
        $query = Expense::with(['category', 'creator']);
        
        if ($request->search) {
            $query->where('expense_number', 'like', "%{$request->search}%");
        }
        
        if ($request->category_id) {
            $query->where('category_id', $request->category_id);
        }
        
        if ($request->start_date && $request->end_date) {
            $query->whereBetween('expense_date', [$request->start_date, $request->end_date]);
        }
        
        if ($request->payment_method) {
            $query->where('payment_method', $request->payment_method);
        }
        
        $expenses = $query->orderBy('expense_date', 'desc')->orderBy('id', 'desc')->paginate(20);
        
        return response()->json($expenses);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'category_id' => 'required|exists:expense_categories,id',
            'expense_date' => 'required|date',
            'amount' => 'required|numeric|min:0.01',
            'payment_method' => 'required|in:cash,bank,cheque',
            'description' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $expense = Expense::create([
            'expense_number' => Expense::generateExpenseNumber(),
            'category_id' => $request->category_id,
            'expense_date' => $request->expense_date,
            'amount' => $request->amount,
            'payment_method' => $request->payment_method,
            'description' => $request->description,
            'created_by' => $request->user()->id ?? null,
        ]);
        
        return response()->json(['message' => 'Expense created successfully', 'expense' => $expense], 201);
    }

    public function show(Expense $expense)
    {
        $expense->load(['category', 'creator']);
        
        return response()->json($expense);
    }

    public function update(Request $request, Expense $expense)
    {
        $validator = Validator::make($request->all(), [
            'category_id' => 'sometimes|exists:expense_categories,id',
            'expense_date' => 'sometimes|date',
            'amount' => 'sometimes|numeric|min:0.01',
            'payment_method' => 'sometimes|in:cash,bank,cheque',
            'description' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $expense->update($request->all());
        
        return response()->json(['message' => 'Expense updated successfully', 'expense' => $expense]);
    }

    public function destroy(Expense $expense)
    {
        $expense->delete();
        
        return response()->json(['message' => 'Expense deleted successfully']);
    }

    public function summary(Request $request)
    {
        $query = Expense::query();
        
        if ($request->start_date && $request->end_date) {
            $query->whereBetween('expense_date', [$request->start_date, $request->end_date]);
        }
        
        if ($request->category_id) {
            $query->where('category_id', $request->category_id);
        }

        $summary = [
            'total_expenses' => $query->count(),
            'total_amount' => $query->sum('amount'),
            'by_method' => [
                'cash' => $query->clone()->where('payment_method', 'cash')->sum('amount'),
                'bank' => $query->clone()->where('payment_method', 'bank')->sum('amount'),
                'cheque' => $query->clone()->where('payment_method', 'cheque')->sum('amount'),
            ],
        ];
        
        return response()->json($summary);
    }

    public function byCategory(Request $request)
    {
        $query = Expense::query();
        
        if ($request->start_date && $request->end_date) {
            $query->whereBetween('expense_date', [$request->start_date, $request->end_date]);
        }

        $byCategory = $query->join('expense_categories', 'expenses.category_id', '=', 'expense_categories.id')
            ->select('expense_categories.name as category_name')
            ->selectRaw('SUM(expenses.amount) as total')
            ->groupBy('expense_categories.id', 'expense_categories.name')
            ->get();
        
        return response()->json($byCategory);
    }

    public function monthly(Request $request)
    {
        $query = Expense::query();
        
        if ($request->year) {
            $query->whereYear('expense_date', $request->year);
        }

        $monthly = $query->selectRaw('MONTH(expense_date) as month, SUM(amount) as total')
            ->groupByRaw('MONTH(expense_date)')
            ->orderBy('month')
            ->get();
        
        return response()->json($monthly);
    }
}