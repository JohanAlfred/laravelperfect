<?php

namespace App\Http\Controllers;

use App\Models\SupplierPayment;
use App\Models\SupplierPaymentAllocation;
use App\Models\Grn;
use App\Models\Cheque;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;

class SupplierPaymentController extends Controller
{
    public function index(Request $request)
    {
        $query = SupplierPayment::with(['supplier', 'creator']);
        
        if ($request->search) {
            $query->where('payment_number', 'like', "%{$request->search}%");
        }
        
        if ($request->supplier_id) {
            $query->where('supplier_id', $request->supplier_id);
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
            'supplier_id' => 'required|exists:suppliers,id',
            'payment_date' => 'required|date',
            'amount' => 'required|numeric|min:0.01',
            'payment_method' => 'required|in:cash,bank,cheque,mixed',
            'cheques' => 'nullable|array',
            'cheques.*.cheque_number' => 'required_with:cheques|string',
            'cheques.*.bank_name' => 'required_with:cheques|string',
            'cheques.*.cheque_date' => 'required_with:cheques|date',
            'allocations' => 'nullable|array',
            'allocations.*.grn_id' => 'required_with:allocations|exists:grns,id',
            'allocations.*.amount' => 'required_with:allocations|numeric|min:0.01',
            'auto_allocate' => 'nullable|boolean',
            'remarks' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $payment = DB::transaction(function () use ($request) {
            $payment = SupplierPayment::create([
                'payment_number' => SupplierPayment::generatePaymentNumber(),
                'supplier_id' => $request->supplier_id,
                'payment_date' => $request->payment_date,
                'amount' => $request->amount,
                'payment_method' => $request->payment_method,
                'remarks' => $request->remarks,
                'created_by' => $request->user()->id ?? null,
            ]);

            // Handle cheque payments (outgoing)
            if ($request->payment_method === 'cheque' && $request->cheques) {
                foreach ($request->cheques as $chequeData) {
                    Cheque::create([
                        'cheque_number' => $chequeData['cheque_number'],
                        'bank_name' => $chequeData['bank_name'],
                        'amount' => $chequeData['amount'],
                        'cheque_date' => $chequeData['cheque_date'],
                        'receive_date' => $request->payment_date,
                        'cheque_type' => 'outgoing',
                        'status' => 'pending',
                        'supplier_id' => $request->supplier_id,
                        'supplier_payment_id' => $payment->id,
                        'remarks' => $chequeData['remarks'] ?? null,
                    ]);
                }
            }

            // Handle allocations
            $amountRemaining = $request->amount;
            
            if ($request->allocations) {
                foreach ($request->allocations as $allocData) {
                    $allocAmount = min($allocData['amount'], $amountRemaining);
                    
                    SupplierPaymentAllocation::create([
                        'supplier_payment_id' => $payment->id,
                        'grn_id' => $allocData['grn_id'],
                        'allocated_amount' => $allocAmount,
                    ]);

                    // Update GRN paid amount
                    $grn = Grn::find($allocData['grn_id']);
                    $grn->paid_amount += $allocAmount;
                    $grn->updatePaymentStatus();
                    
                    $amountRemaining -= $allocAmount;
                }
            } elseif ($request->auto_allocate) {
                // Auto allocate to oldest unpaid GRNs
                $supplier = Supplier::find($request->supplier_id);
                $unpaidGrns = $supplier->grns()
                    ->where('payment_status', '!=', 'paid')
                    ->orderBy('grn_date')
                    ->get();

                foreach ($unpaidGrns as $grn) {
                    if ($amountRemaining <= 0) break;
                    
                    $allocAmount = min($grn->balance_amount, $amountRemaining);
                    
                    SupplierPaymentAllocation::create([
                        'supplier_payment_id' => $payment->id,
                        'grn_id' => $grn->id,
                        'allocated_amount' => $allocAmount,
                    ]);

                    $grn->paid_amount += $allocAmount;
                    $grn->updatePaymentStatus();
                    
                    $amountRemaining -= $allocAmount;
                }
            }

            return $payment;
        });

        return response()->json(['message' => 'Supplier payment created successfully', 'payment' => $payment], 201);
    }

    public function show(SupplierPayment $payment)
    {
        $payment->load(['supplier', 'creator', 'allocations.grn', 'cheques']);
        
        return response()->json($payment);
    }

    public function destroy(SupplierPayment $payment)
    {
        DB::transaction(function () use ($payment) {
            // Reverse allocations
            foreach ($payment->allocations as $allocation) {
                $grn = $allocation->grn;
                $grn->paid_amount -= $allocation->allocated_amount;
                $grn->updatePaymentStatus();
            }
            
            $payment->allocations()->delete();
            $payment->cheques()->delete();
            $payment->delete();
        });
        
        return response()->json(['message' => 'Payment deleted successfully']);
    }

    public function getSupplierPayments(Request $request, Supplier $supplier)
    {
        $payments = $supplier->supplierPayments()
            ->orderBy('payment_date', 'desc')
            ->paginate(20);
        
        return response()->json($payments);
    }

    public function summary(Request $request)
    {
        $query = SupplierPayment::query();
        
        if ($request->start_date && $request->end_date) {
            $query->whereBetween('payment_date', [$request->start_date, $request->end_date]);
        }
        
        if ($request->supplier_id) {
            $query->where('supplier_id', $request->supplier_id);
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