<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ReceiptController;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/receipt/{sale}/print', [ReceiptController::class, 'printReceipt'])->name('receipts.print');
Route::get('/receipt/{sale}/download', [ReceiptController::class, 'downloadReceipt'])->name('receipts.download');
Route::get('/receipts/search', [ReceiptController::class, 'search'])->name('receipts.search');
Route::get('/receipts/{sale}/history', [ReceiptController::class, 'getEditHistory']);
