<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ReceiptController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\GrnController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\SupplierPaymentController;
use App\Http\Controllers\ChequeController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\ExpenseCategoryController;

// Home redirect
Route::get('/', function () {
    return redirect('/dashboard');
});

// Receipt Routes
Route::get('/receipt/{sale}/print', [ReceiptController::class, 'printReceipt'])->name('receipts.print');

// Page Routes
Route::get('/dashboard', [PageController::class, 'dashboard'])->name('dashboard');
Route::get('/billing/create', [PageController::class, 'billing'])->name('billing.create');
Route::post('/billing', [SaleController::class, 'store'])->name('billing.store');
Route::get('/grn/create', [PageController::class, 'grn'])->name('grn.create');
Route::post('/grn', [GrnController::class, 'store'])->name('grn.store');
Route::get('/payments/create', [PageController::class, 'payments'])->name('payments.create');
Route::post('/payments', [PaymentController::class, 'store'])->name('payments.store');
Route::get('/supplier-payments/create', [PageController::class, 'supplierPayments'])->name('supplier-payments.create');
Route::post('/supplier-payments', [SupplierPaymentController::class, 'store'])->name('supplier-payments.store');
Route::get('/cheques', [PageController::class, 'cheques'])->name('cheques.index');
Route::put('/cheques/{cheque}', [ChequeController::class, 'update'])->name('cheques.update');
Route::get('/expenses/create', [PageController::class, 'expenses'])->name('expenses.create');
Route::post('/expenses', [ExpenseController::class, 'store'])->name('expenses.store');
Route::get('/items', [PageController::class, 'items'])->name('items.index');
Route::post('/items', [ItemController::class, 'store'])->name('items.store');
Route::delete('/items/{item}', [ItemController::class, 'destroy'])->name('items.destroy');
Route::get('/customers', [PageController::class, 'customers'])->name('customers.index');
Route::post('/customers', [CustomerController::class, 'store'])->name('customers.store');
Route::delete('/customers/{customer}', [CustomerController::class, 'destroy'])->name('customers.destroy');
Route::get('/suppliers', [PageController::class, 'suppliers'])->name('suppliers.index');
Route::post('/suppliers', [SupplierController::class, 'store'])->name('suppliers.store');
Route::delete('/suppliers/{supplier}', [SupplierController::class, 'destroy'])->name('suppliers.destroy');
Route::get('/categories', [PageController::class, 'categories'])->name('categories.index');
Route::post('/categories', [ExpenseCategoryController::class, 'store'])->name('categories.store');
Route::delete('/categories/{category}', [ExpenseCategoryController::class, 'destroy'])->name('categories.destroy');
Route::get('/reports', [PageController::class, 'reports'])->name('reports.index');
Route::get('/search', [PageController::class, 'search'])->name('search');
