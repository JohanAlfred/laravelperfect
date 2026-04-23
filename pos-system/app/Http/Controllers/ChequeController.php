<?php

namespace App\Http\Controllers;

use App\Models\Cheque;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ChequeController extends Controller
{
    public function index(Request $request)
    {
        $query = Cheque::query();
        
        if ($request->search) {
            $query->where('cheque_number', 'like', "%{$request->search}%");
        }
        
        if ($request->cheque_type) {
            $query->where('cheque_type', $request->cheque_type);
        }
        
        if ($request->status) {
            $query->where('status', $request->status);
        }
        
        if ($request->customer_id) {
            $query->where('customer_id', $request->customer_id);
        }
        
        if ($request->supplier_id) {
            $query->where('supplier_id', $request->supplier_id);
        }
        
        if ($request->start_date && $request->end_date) {
            $query->whereBetween('cheque_date', [$request->start_date, $request->end_date]);
        }
        
        $cheques = $query->orderBy('cheque_date', 'desc')->paginate(20);
        
        return response()->json($cheques);
    }

    public function show(Cheque $cheque)
    {
        return response()->json($cheque);
    }

    public function update(Request $request, Cheque $cheque)
    {
        $validator = Validator::make($request->all(), [
            'status' => 'required|in:pending,cleared,bounced,cancelled',
            'remarks' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $cheque->update($request->all());
        
        return response()->json(['message' => 'Cheque updated successfully', 'cheque' => $cheque]);
    }

    public function updateStatus(Request $request, Cheque $cheque)
    {
        $validator = Validator::make($request->all(), [
            'status' => 'required|in:pending,cleared,bounced,cancelled',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $oldStatus = $cheque->status;
        $cheque->status = $request->status;
        $cheque->save();

        // If cheque bounces, reverse the payment allocation
        if ($request->status === 'bounced' && $cheque->payment_id) {
            $payment = $cheque->payment;
            if ($payment) {
                foreach ($payment->allocations as $allocation) {
                    $sale = $allocation->sale;
                    $sale->paid_amount -= $allocation->allocated_amount;
                    $sale->updatePaymentStatus();
                }
            }
        }

        // If cheque bounces for supplier payment
        if ($request->status === 'bounced' && $cheque->supplier_payment_id) {
            $payment = $cheque->supplierPayment;
            if ($payment) {
                foreach ($payment->allocations as $allocation) {
                    $grn = $allocation->grn;
                    $grn->paid_amount -= $allocation->allocated_amount;
                    $grn->updatePaymentStatus();
                }
            }
        }

        return response()->json([
            'message' => "Cheque status updated from {$oldStatus} to {$request->status}",
            'cheque' => $cheque
        ]);
    }

    public function destroy(Cheque $cheque)
    {
        $cheque->delete();
        
        return response()->json(['message' => 'Cheque deleted successfully']);
    }

    public function incoming(Request $request)
    {
        $cheques = Cheque::where('cheque_type', 'incoming')
            ->when($request->status, function ($query) use ($request) {
                $query->where('status', $request->status);
            })
            ->orderBy('cheque_date', 'desc')
            ->paginate(20);
        
        return response()->json($cheques);
    }

    public function outgoing(Request $request)
    {
        $cheques = Cheque::where('cheque_type', 'outgoing')
            ->when($request->status, function ($query) use ($request) {
                $query->where('status', $request->status);
            })
            ->orderBy('cheque_date', 'desc')
            ->paginate(20);
        
        return response()->json($cheques);
    }

    public function summary(Request $request)
    {
        $query = Cheque::query();
        
        if ($request->start_date && $request->end_date) {
            $query->whereBetween('cheque_date', [$request->start_date, $request->end_date]);
        }

        $summary = [
            'total_cheques' => $query->count(),
            'total_amount' => $query->sum('amount'),
            'by_status' => [
                'pending' => $query->clone()->where('status', 'pending')->sum('amount'),
                'cleared' => $query->clone()->where('status', 'cleared')->sum('amount'),
                'bounced' => $query->clone()->where('status', 'bounced')->sum('amount'),
                'cancelled' => $query->clone()->where('status', 'cancelled')->sum('amount'),
            ],
            'incoming' => [
                'count' => $query->clone()->where('cheque_type', 'incoming')->count(),
                'amount' => $query->clone()->where('cheque_type', 'incoming')->sum('amount'),
            ],
            'outgoing' => [
                'count' => $query->clone()->where('cheque_type', 'outgoing')->count(),
                'amount' => $query->clone()->where('cheque_type', 'outgoing')->sum('amount'),
            ],
        ];
        
        return response()->json($summary);
    }
}