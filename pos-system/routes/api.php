<?php

use App\Http\Controllers\ItemController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\ExpenseCategoryController;
use App\Http\Controllers\GrnController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\SupplierPaymentController;
use App\Http\Controllers\ChequeController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

// Master Module - Items
Route::apiResource('items', ItemController::class);
Route::get('items/active', [ItemController::class, 'getActiveItems']);
Route::get('items/categories', [ItemController::class, 'getCategories']);

// Master Module - Customers
Route::apiResource('customers', CustomerController::class);
Route::get('customers/active', [CustomerController::class, 'getActiveCustomers']);
Route::get('customers/{customer}/balance', [CustomerController::class, 'getCustomerBalance']);
Route::get('customers/{customer}/unpaid-invoices', [CustomerController::class, 'getUnpaidInvoices']);

// Master Module - Suppliers
Route::apiResource('suppliers', SupplierController::class);
Route::get('suppliers/active', [SupplierController::class, 'getActiveSuppliers']);
Route::get('suppliers/{supplier}/balance', [SupplierController::class, 'getSupplierBalance']);
Route::get('suppliers/{supplier}/unpaid-grns', [SupplierController::class, 'getUnpaidGrns']);

// Master Module - Expense Categories
Route::apiResource('expense-categories', ExpenseCategoryController::class);
Route::get('expense-categories/active', [ExpenseCategoryController::class, 'getActiveCategories']);

// GRN (Purchase) Module
Route::apiResource('grns', GrnController::class);
Route::post('grns/{grn}/add-items', [GrnController::class, 'addItems']);
Route::get('grns/{grn}/available-items', [GrnController::class, 'getAvailableItems']);
Route::get('grns-unpaid', [GrnController::class, 'getUnpaidGrns']);
Route::get('grns-summary', [GrnController::class, 'summary']);

// Sales (Billing) Module
Route::apiResource('sales', SaleController::class);
Route::get('sales-unpaid', [SaleController::class, 'getUnpaidInvoices']);
Route::get('sales-summary', [SaleController::class, 'summary']);
Route::get('sales-search', [SaleController::class, 'search']);
Route::put('sales/{sale}/items', [SaleController::class, 'updateItems']);
Route::delete('sales/{sale}/items/{saleItem}', [SaleController::class, 'removeItem']);

// Customer Payments
Route::apiResource('payments', PaymentController::class);
Route::get('payments-customer/{customer}', [PaymentController::class, 'getCustomerPayments']);
Route::get('payments-summary', [PaymentController::class, 'summary']);

// Supplier Payments
Route::apiResource('supplier-payments', SupplierPaymentController::class);
Route::get('supplier-payments-supplier/{supplier}', [SupplierPaymentController::class, 'getSupplierPayments']);
Route::get('supplier-payments-summary', [SupplierPaymentController::class, 'summary']);

// Cheque Management
Route::apiResource('cheques', ChequeController::class);
Route::put('cheques/{cheque}/status', [ChequeController::class, 'updateStatus']);
Route::get('cheques-incoming', [ChequeController::class, 'incoming']);
Route::get('cheques-outgoing', [ChequeController::class, 'outgoing']);
Route::get('cheques-summary', [ChequeController::class, 'summary']);

// Expenses
Route::apiResource('expenses', ExpenseController::class);
Route::get('expenses-summary', [ExpenseController::class, 'summary']);
Route::get('expenses-by-category', [ExpenseController::class, 'byCategory']);
Route::get('expenses-monthly', [ExpenseController::class, 'monthly']);

// Reports
Route::get('reports/sales', [ReportController::class, 'salesReport']);
Route::get('reports/sales-by-customer', [ReportController::class, 'salesByCustomer']);
Route::get('reports/purchase', [ReportController::class, 'purchaseReport']);
Route::get('reports/purchase-by-supplier', [ReportController::class, 'purchaseBySupplier']);
Route::get('reports/stock', [ReportController::class, 'stockReport']);
Route::get('reports/fifo-batches', [ReportController::class, 'fifoBatches']);
Route::get('reports/profit', [ReportController::class, 'profitReport']);
Route::get('reports/expense', [ReportController::class, 'expenseReport']);
Route::get('reports/expense-by-category', [ReportController::class, 'expenseByCategory']);
Route::get('reports/expense-monthly', [ReportController::class, 'expenseMonthly']);
Route::get('reports/customer-payments', [ReportController::class, 'customerPaymentReport']);
Route::get('reports/supplier-payments', [ReportController::class, 'supplierPaymentReport']);
Route::get('reports/cheque', [ReportController::class, 'chequeReport']);
Route::get('reports/dashboard', [ReportController::class, 'dashboard']);
