<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\Sale;
use App\Models\Cheque;
use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;

class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $query = Payment::with(['customer', 'creator']);
        
        if ($request->search) {
            $query->where('payment_number', 'like', "%{$request->search}%");
        }
        
        if ($request->customer_id) {
            $query->where('customer_id', $request->customer_id);
        }
        
        if ($request->start_date && $request->end_date) {
            $query->whereBetween('payment_date', [$request->start_date, $request->end_date]);
        }
        
        if ($request->payment_method) {
            $query->where('payment_method', $request->payment_method);
        }
        
        $payments = $query->orderBy('payment_date', 'desc')->orderBy('id', 'desc')->paginate(20);
        
        return response()->json($payments);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'customer_id' => 'required|exists:customers,id',
            'payment_date' => 'required|date',
            'amount' => 'required|numeric|min:0.01',
            'payment_method' => 'required|in:cash,bank,cheque,mixed',
            'cheques' => 'nullable|array',
            'cheques.*.cheque_number' => 'required_with:cheques|string',
            'cheques.*.bank_name' => 'required_with:cheques|string',
            'cheques.*.cheque_date' => 'required_with:cheques|date',
            'allocations' => 'nullable|array',
            'allocations.*.sale_id' => 'required_with:allocations|exists:sales,id',
            'allocations.*.amount' => 'required_with:allocations|numeric|min:0.01',
            'auto_allocate' => 'nullable|boolean',
            'remarks' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $payment = DB::transaction(function () use ($request) {
            $payment = Payment::create([
                'payment_number' => Payment::generatePaymentNumber(),
                'customer_id' => $request->customer_id,
                'payment_date' => $request->payment_date,
                'amount' => $request->amount,
                'payment_method' => $request->payment_method,
                'remarks' => $request->remarks,
                'created_by' => $request->user()->id ?? null,
            ]);

            // Handle cheque payments
            if ($request->payment_method === 'cheque' && $request->cheques) {
                foreach ($request->cheques as $chequeData) {
                    Cheque::create([
                        'cheque_number' => $chequeData['cheque_number'],
                        'bank_name' => $chequeData['bank_name'],
                        'amount' => $chequeData['amount'],
                        'cheque_date' => $chequeData['cheque_date'],
                        'receive_date' => $request->payment_date,
                        'cheque_type' => 'incoming',
                        'status' => 'pending',
                        'customer_id' => $request->customer_id,
                        'payment_id' => $payment->id,
                        'remarks' => $chequeData['remarks'] ?? null,
                    ]);
                }
            }

            // Handle allocations
            $amountRemaining = $request->amount;
            
            if ($request->allocations) {
                foreach ($request->allocations as $allocData) {
                    $allocAmount = min($allocData['amount'], $amountRemaining);
                    
                    PaymentAllocation::create([
                        'payment_id' => $payment->id,
                        'sale_id' => $allocData['sale_id'],
                        'allocated_amount' => $allocAmount,
                    ]);

                    // Update sale paid amount
                    $sale = Sale::find($allocData['sale_id']);
                    $sale->paid_amount += $allocAmount;
                    $sale->updatePaymentStatus();
                    
                    $amountRemaining -= $allocAmount;
                }
            } elseif ($request->auto_allocate) {
                // Auto allocate to oldest unpaid invoices
                $customer = Customer::find($request->customer_id);
                $unpaidInvoices = $customer->sales()
                    ->where('payment_status', '!=', 'paid')
                    ->orderBy('sale_date')
                    ->get();

                foreach ($unpaidInvoices as $sale) {
                    if ($amountRemaining <= 0) break;
                    
                    $allocAmount = min($sale->balance_amount, $amountRemaining);
                    
                    PaymentAllocation::create([
                        'payment_id' => $payment->id,
                        'sale_id' => $sale->id,
                        'allocated_amount' => $allocAmount,
                    ]);

                    $sale->paid_amount += $allocAmount;
                    $sale->updatePaymentStatus();
                    
                    $amountRemaining -= $allocAmount;
                }
            }

            return $payment;
        });

        return response()->json(['message' => 'Payment created successfully', 'payment' => $payment], 201);
    }

    public function show(Payment $payment)
    {
        $payment->load(['customer', 'creator', 'allocations.sale', 'cheques']);
        
        return response()->json($payment);
    }

    public function destroy(Payment $payment)
    {
        DB::transaction(function () use ($payment) {
            // Reverse allocations
            foreach ($payment->allocations as $allocation) {
                $sale = $allocation->sale;
                $sale->paid_amount -= $allocation->allocated_amount;
                $sale->updatePaymentStatus();
            }
            
            $payment->allocations()->delete();
            $payment->cheques()->delete();
            $payment->delete();
        });
        
        return response()->json(['message' => 'Payment deleted successfully']);
    }

    public function getCustomerPayments(Request $request, Customer $customer)
    {
        $payments = $customer->payments()
            ->orderBy('payment_date', 'desc')
            ->paginate(20);
        
        return response()->json($payments);
    }

    public function summary(Request $request)
    {
        $query = Payment::query();
        
        if ($request->start_date && $request->end_date) {
            $query->whereBetween('payment_date', [$request->start_date, $request->end_date]);
        }
        
        if ($request->customer_id) {
            $query->where('customer_id', $request->customer_id);
        }

        $summary = [
            'total_payments' => $query->count(),
            'total_amount' => $query->sum('amount'),
            'by_method' => [
                'cash' => $query->clone()->where('payment_method', 'cash')->sum('amount'),
                'bank' => $query->clone()->where('payment_method', 'bank')->sum('amount'),
                'cheque' => $query->clone()->where('payment_method', 'cheque')->sum('amount'),
            ],
        ];
        
        return response()->json($summary);
    }
}