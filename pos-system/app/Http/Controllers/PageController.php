<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\Customer;
use App\Models\Supplier;
use App\Models\ExpenseCategory;
use App\Models\Sale;
use App\Models\Grn;
use App\Models\Cheque;
use App\Models\Expense;
use Illuminate\Http\Request;

class PageController extends Controller
{
    public function dashboard()
    {
        $today = now()->toDateString();
        
        $salesToday = Sale::whereDate('sale_date', $today)->get();
        $recentSales = Sale::with('customer')->orderBy('id', 'desc')->limit(5)->get();
        $recentGrns = Grn::with('supplier')->orderBy('id', 'desc')->limit(5)->get();
        
        $receivables = Sale::where('payment_status', '!=', 'paid')->sum('balance_amount');
        $payables = Grn::where('payment_status', '!=', 'paid')->sum('balance_amount');
        
        return view('pages.dashboard', compact('salesToday', 'recentSales', 'recentGrns', 'receivables', 'payables'));
    }
    
    public function billing()
    {
        $items = Item::where('is_active', true)->orderBy('name')->get();
        $customers = Customer::where('is_active', true)->orderBy('name')->get();
        
        return view('pages.billing', compact('items', 'customers'));
    }
    
    public function grn()
    {
        $items = Item::where('is_active', true)->orderBy('name')->get();
        $suppliers = Supplier::where('is_active', true)->orderBy('name')->get();
        
        return view('pages.grn', compact('items', 'suppliers'));
    }
    
    public function payments()
    {
        $customers = Customer::where('is_active', true)->orderBy('name')->get();
        
        return view('pages.payments', compact('customers'));
    }
    
    public function supplierPayments()
    {
        $suppliers = Supplier::where('is_active', true)->orderBy('name')->get();
        
        return view('pages.supplier-payments', compact('suppliers'));
    }
    
    public function cheques(Request $request)
    {
        $type = $request->get('type', 'incoming');
        $cheques = Cheque::where('cheque_type', $type)->orderBy('cheque_date', 'desc')->get();
        
        return view('pages.cheques', compact('cheques', 'type'));
    }
    
    public function expenses()
    {
        $categories = ExpenseCategory::where('is_active', true)->orderBy('name')->get();
        
        return view('pages.expenses', compact('categories'));
    }
    
    public function items()
    {
        $items = Item::orderBy('name')->paginate(20);
        
        return view('pages.items', compact('items'));
    }
    
    public function customers()
    {
        $customers = Customer::orderBy('name')->paginate(20);
        
        return view('pages.customers', compact('customers'));
    }
    
    public function suppliers()
    {
        $suppliers = Supplier::orderBy('name')->paginate(20);
        
        return view('pages.suppliers', compact('suppliers'));
    }
    
    public function categories()
    {
        $categories = ExpenseCategory::orderBy('name')->get();
        
        return view('pages.categories', compact('categories'));
    }
    
    public function reports(Request $request)
    {
        $startDate = $request->get('start_date');
        $endDate = $request->get('end_date');
        
        $salesQuery = Sale::query();
        $purchaseQuery = Grn::query();
        $expenseQuery = Expense::query();
        
        if ($startDate && $endDate) {
            $salesQuery->whereBetween('sale_date', [$startDate, $endDate]);
            $purchaseQuery->whereBetween('grn_date', [$startDate, $endDate]);
            $expenseQuery->whereBetween('expense_date', [$startDate, $endDate]);
        }
        
        $salesReport = [
            'total_amount' => $salesQuery->sum('total_amount'),
            'total_sales' => $salesQuery->count(),
        ];
        
        $purchaseReport = [
            'total_amount' => $purchaseQuery->sum('total_amount'),
            'total_grns' => $purchaseQuery->count(),
        ];
        
        $expenseReport = [
            'total_amount' => $expenseQuery->sum('amount'),
            'total_expenses' => $expenseQuery->count(),
        ];
        
        // Simple profit calculation
        $totalSales = $salesQuery->sum('total_amount');
        $totalExpenses = $expenseQuery->sum('amount');
        $profitReport = [
            'net_profit' => $totalSales - $totalExpenses,
        ];
        
        return view('pages.reports', compact('salesReport', 'purchaseReport', 'expenseReport', 'profitReport'));
    }
    
    public function search(Request $request)
    {
        $query = Sale::query();
        
        if ($request->invoice_number) {
            $query->where('invoice_number', 'like', "%{$request->invoice_number}%");
        }
        
        if ($request->customer_name) {
            $query->whereHas('customer', function ($q) use ($request) {
                $q->where('name', 'like', "%{$request->customer_name}%");
            });
        }
        
        if ($request->start_date) {
            $query->where('sale_date', '>=', $request->start_date);
        }
        
        if ($request->end_date) {
            $query->where('sale_date', '<=', $request->end_date);
        }
        
        $sales = $query->with('customer')->orderBy('sale_date', 'desc')->paginate(20);
        
        return view('pages.search', compact('sales'));
    }
}