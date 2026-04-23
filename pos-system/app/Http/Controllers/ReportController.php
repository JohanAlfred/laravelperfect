<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SaleItemGrnReference;
use App\Models\Grn;
use App\Models\GrnItem;
use App\Models\Item;
use App\Models\Customer;
use App\Models\Supplier;
use App\Models\Payment;
use App\Models\SupplierPayment;
use App\Models\Cheque;
use App\Models\Expense;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function salesReport(Request $request)
    {
        $query = Sale::query();
        
        if ($request->start_date && $request->end_date) {
            $query->whereBetween('sale_date', [$request->start_date, $request->end_date]);
        }
        
        if ($request->customer_id) {
            $query->where('customer_id', $request->customer_id);
        }

        $report = [
            'total_sales' => $query->count(),
            'total_amount' => $query->sum('total_amount'),
            'total_paid' => $query->sum('paid_amount'),
            'total_balance' => $query->sum('balance_amount'),
            'by_status' => [
                'paid' => $query->clone()->where('payment_status', 'paid')->count(),
                'partial' => $query->clone()->where('payment_status', 'partial')->count(),
                'unpaid' => $query->clone()->where('payment_status', 'unpaid')->count(),
            ],
        ];
        
        return response()->json($report);
    }

    public function salesByCustomer(Request $request)
    {
        $query = Sale::query();
        
        if ($request->start_date && $request->end_date) {
            $query->whereBetween('sale_date', [$request->start_date, $request->end_date]);
        }

        $byCustomer = $query->join('customers', 'sales.customer_id', '=', 'customers.id')
            ->select('customers.id', 'customers.name')
            ->selectRaw('COUNT(sales.id) as total_sales, SUM(sales.total_amount) as total_amount')
            ->groupBy('customers.id', 'customers.name')
            ->orderByDesc('total_amount')
            ->get();
        
        return response()->json($byCustomer);
    }

    public function purchaseReport(Request $request)
    {
        $query = Grn::query();
        
        if ($request->start_date && $request->end_date) {
            $query->whereBetween('grn_date', [$request->start_date, $request->end_date]);
        }
        
        if ($request->supplier_id) {
            $query->where('supplier_id', $request->supplier_id);
        }

        $report = [
            'total_grns' => $query->count(),
            'total_amount' => $query->sum('total_amount'),
            'total_paid' => $query->sum('paid_amount'),
            'total_balance' => $query->sum('balance_amount'),
            'by_status' => [
                'paid' => $query->clone()->where('payment_status', 'paid')->count(),
                'partial' => $query->clone()->where('payment_status', 'partial')->count(),
                'unpaid' => $query->clone()->where('payment_status', 'unpaid')->count(),
            ],
        ];
        
        return response()->json($report);
    }

    public function purchaseBySupplier(Request $request)
    {
        $query = Grn::query();
        
        if ($request->start_date && $request->end_date) {
            $query->whereBetween('grn_date', [$request->start_date, $request->end_date]);
        }

        $bySupplier = $query->join('suppliers', 'grns.supplier_id', '=', 'suppliers.id')
            ->select('suppliers.id', 'suppliers.name')
            ->selectRaw('COUNT(grns.id) as total_grns, SUM(grns.total_amount) as total_amount')
            ->groupBy('suppliers.id', 'suppliers.name')
            ->orderByDesc('total_amount')
            ->get();
        
        return response()->json($bySupplier);
    }

    public function stockReport(Request $request)
    {
        $items = Item::with('grnItems.grn')
            ->get()
            ->map(function ($item) {
                $purchased = $item->grnItems->sum('remaining_qty');
                $sold = $item->saleItems->sum('quantity');
                $currentStock = $purchased - $sold;
                
                return [
                    'item' => $item,
                    'purchased_qty' => $purchased,
                    'sold_qty' => $sold,
                    'current_stock' => $currentStock,
                    'total_value' => $purchased * $item->cost_price,
                ];
            });
        
        return response()->json($items);
    }

    public function fifoBatches(Request $request)
    {
        $grnItems = GrnItem::with(['item', 'grn.supplier'])
            ->where('remaining_qty', '>', 0)
            ->orderBy('grn.grn_date')
            ->get();
        
        return response()->json($grnItems);
    }

    public function profitReport(Request $request)
    {
        $query = Sale::query();
        
        if ($request->start_date && $request->end_date) {
            $query->whereBetween('sale_date', [$request->start_date, $request->end_date]);
        }

        $sales = $query->get();
        $totalSalesAmount = $sales->sum('total_amount');
        
        // Calculate cost using FIFO references
        $totalCost = 0;
        foreach ($sales as $sale) {
            foreach ($sale->saleItems as $saleItem) {
                foreach ($saleItem->grnReferences as $ref) {
                    $totalCost += $ref->total_cost;
                }
            }
        }

        // Get expenses
        $expenseQuery = Expense::query();
        if ($request->start_date && $request->end_date) {
            $expenseQuery->whereBetween('expense_date', [$request->start_date, $request->end_date]);
        }
        $totalExpenses = $expenseQuery->sum('amount');

        $report = [
            'total_sales' => $totalSalesAmount,
            'total_cost' => $totalCost,
            'gross_profit' => $totalSalesAmount - $totalCost,
            'total_expenses' => $totalExpenses,
            'net_profit' => ($totalSalesAmount - $totalCost) - $totalExpenses,
            'profit_margin' => $totalSalesAmount > 0 ? (($totalSalesAmount - $totalCost - $totalExpenses) / $totalSalesAmount) * 100 : 0,
        ];
        
        return response()->json($report);
    }

    public function expenseReport(Request $request)
    {
        $query = Expense::query();
        
        if ($request->start_date && $request->end_date) {
            $query->whereBetween('expense_date', [$request->start_date, $request->end_date]);
        }

        $report = [
            'total_expenses' => $query->count(),
            'total_amount' => $query->sum('amount'),
        ];
        
        return response()->json($report);
    }

    public function expenseByCategory(Request $request)
    {
        $query = Expense::query();
        
        if ($request->start_date && $request->end_date) {
            $query->whereBetween('expense_date', [$request->start_date, $request->end_date]);
        }

        $byCategory = $query->join('expense_categories', 'expenses.category_id', '=', 'expense_categories.id')
            ->select('expense_categories.name as category')
            ->selectRaw('COUNT(expenses.id) as count, SUM(expenses.amount) as total')
            ->groupBy('expense_categories.id', 'expense_categories.name')
            ->orderByDesc('total')
            ->get();
        
        return response()->json($byCategory);
    }

    public function expenseMonthly(Request $request)
    {
        $query = Expense::query();
        
        if ($request->start_date && $request->end_date) {
            $query->whereBetween('expense_date', [$request->start_date, $request->end_date]);
        }

        $monthly = $query->selectRaw('MONTH(expense_date) as month, SUM(amount) as total')
            ->groupByRaw('MONTH(expense_date)')
            ->orderBy('month')
            ->get();
        
        return response()->json($monthly);
    }

    public function customerPaymentReport(Request $request)
    {
        $query = Payment::query();
        
        if ($request->start_date && $request->end_date) {
            $query->whereBetween('payment_date', [$request->start_date, $request->end_date]);
        }

        $report = [
            'total_payments' => $query->count(),
            'total_amount' => $query->sum('amount'),
            'by_method' => [
                'cash' => $query->clone()->where('payment_method', 'cash')->sum('amount'),
                'bank' => $query->clone()->where('payment_method', 'bank')->sum('amount'),
                'cheque' => $query->clone()->where('payment_method', 'cheque')->sum('amount'),
            ],
        ];
        
        return response()->json($report);
    }

    public function supplierPaymentReport(Request $request)
    {
        $query = SupplierPayment::query();
        
        if ($request->start_date && $request->end_date) {
            $query->whereBetween('payment_date', [$request->start_date, $request->end_date]);
        }

        $report = [
            'total_payments' => $query->count(),
            'total_amount' => $query->sum('amount'),
            'by_method' => [
                'cash' => $query->clone()->where('payment_method', 'cash')->sum('amount'),
                'bank' => $query->clone()->where('payment_method', 'bank')->sum('amount'),
                'cheque' => $query->clone()->where('payment_method', 'cheque')->sum('amount'),
            ],
        ];
        
        return response()->json($report);
    }

    public function chequeReport(Request $request)
    {
        $query = Cheque::query();
        
        if ($request->start_date && $request->end_date) {
            $query->whereBetween('cheque_date', [$request->start_date, $request->end_date]);
        }

        $report = [
            'total_cheques' => $query->count(),
            'total_amount' => $query->sum('amount'),
            'by_type' => [
                'incoming' => $query->clone()->where('cheque_type', 'incoming')->sum('amount'),
                'outgoing' => $query->clone()->where('cheque_type', 'outgoing')->sum('amount'),
            ],
            'by_status' => [
                'pending' => $query->clone()->where('status', 'pending')->sum('amount'),
                'cleared' => $query->clone()->where('status', 'cleared')->sum('amount'),
                'bounced' => $query->clone()->where('status', 'bounced')->sum('amount'),
                'cancelled' => $query->clone()->where('status', 'cancelled')->sum('amount'),
            ],
        ];
        
        return response()->json($report);
    }

    public function dashboard(Request $request)
    {
        $today = now()->toDateString();
        
        $salesToday = Sale::whereDate('sale_date', $today)->count();
        $salesAmountToday = Sale::whereDate('sale_date', $today)->sum('total_amount');
        
        $grnsToday = Grn::whereDate('grn_date', $today)->count();
        $grnsAmountToday = Grn::whereDate('grn_date', $today)->sum('total_amount');
        
        $paymentsToday = Payment::whereDate('payment_date', $today)->sum('amount');
        $supplierPaymentsToday = SupplierPayment::whereDate('payment_date', $today)->sum('amount');
        
        $expensesToday = Expense::whereDate('expense_date', $today)->sum('amount');
        
        // Current stock value
        $totalStockValue = GrnItem::join('items', 'grn_items.item_id', '=', 'items.id')
            ->sum(DB::raw('grn_items.remaining_qty * items.cost_price'));
        
        // Receivables
        $receivables = Sale::where('payment_status', '!=', 'paid')->sum('balance_amount');
        
        // Payables
        $payables = Grn::where('payment_status', '!=', 'paid')->sum('balance_amount');

        return response()->json([
            'today' => [
                'sales_count' => $salesToday,
                'sales_amount' => $salesAmountToday,
                'grns_count' => $grnsToday,
                'grns_amount' => $grnsAmountToday,
                'customer_payments' => $paymentsToday,
                'supplier_payments' => $supplierPaymentsToday,
                'expenses' => $expensesToday,
            ],
            'stock_value' => $totalStockValue,
            'receivables' => $receivables,
            'payables' => $payables,
        ]);
    }
}