<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Models\Payment;
use App\Models\EditedSalesLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\DB;

class ReceiptController extends Controller
{
    public function printReceipt(Sale $sale)
    {
        $sale->load([
            'customer',
            'saleItems.item',
            'saleItems.grnReferences.grn',
            'payments' => function ($query) {
                $query->orderBy('payment_date', 'desc');
            }
        ]);

        return view('receipts.thermal', [
            'sale' => $sale,
            'company' => [
                'name' => config('app.name', 'POS System'),
                'address' => config('app.address', ''),
                'phone' => config('app.phone', ''),
            ]
        ]);
    }

    public function downloadReceipt(Sale $sale)
    {
        $sale->load([
            'customer',
            'saleItems.item',
            'saleItems.grnReferences.grn',
            'payments'
        ]);

        $pdf = \PDF::loadView('receipts.thermal', [
            'sale' => $sale,
            'company' => [
                'name' => config('app.name', 'POS System'),
                'address' => config('app.address', ''),
                'phone' => config('app.phone', ''),
            ]
        ]);

        return $pdf->download("receipt-{$sale->invoice_number}.pdf");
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

        $sales = $query->with('customer')
            ->select('id', 'invoice_number', 'sale_date', 'total_amount', 'paid_amount', 'balance_amount', 'payment_status', 'customer_id')
            ->orderBy('sale_date', 'desc')
            ->paginate(20);

        return response()->json($sales);
    }

    public function getEditHistory(Sale $sale)
    {
        $history = $sale->editedSalesLogs()
            ->with('editor:id,name')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($history);
    }
}