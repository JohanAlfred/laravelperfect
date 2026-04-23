<?php

namespace App\Http\Controllers;

use App\Models\Grn;
use App\Models\GrnItem;
use App\Models\Supplier;
use App\Models\SupplierPaymentAllocation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;

class GrnController extends Controller
{
    public function index(Request $request)
    {
        $query = Grn::with(['supplier', 'creator']);
        
        if ($request->search) {
            $query->where('grn_number', 'like', "%{$request->search}%");
        }
        
        if ($request->supplier_id) {
            $query->where('supplier_id', $request->supplier_id);
        }
        
        if ($request->start_date && $request->end_date) {
            $query->whereBetween('grn_date', [$request->start_date, $request->end_date]);
        }
        
        if ($request->payment_status) {
            $query->where('payment_status', $request->payment_status);
        }
        
        $grns = $query->orderBy('grn_date', 'desc')->orderBy('id', 'desc')->paginate(20);
        
        return response()->json($grns);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'supplier_id' => 'required|exists:suppliers,id',
            'grn_date' => 'required|date',
            'items' => 'required|array|min:1',
            'items.*.item_id' => 'required|exists:items,id',
            'items.*.quantity' => 'required|numeric|min:0.001',
            'items.*.unit_cost' => 'required|numeric|min:0',
            'remarks' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        DB::transaction(function () use ($request) {
            $grn = Grn::create([
                'grn_number' => Grn::generateGrnNumber(),
                'supplier_id' => $request->supplier_id,
                'grn_date' => $request->grn_date,
                'remarks' => $request->remarks,
                'created_by' => $request->user()->id ?? null,
            ]);

            $totalAmount = 0;

            foreach ($request->items as $itemData) {
                $totalCost = $itemData['quantity'] * $itemData['unit_cost'];
                $totalAmount += $totalCost;

                GrnItem::create([
                    'grn_id' => $grn->id,
                    'item_id' => $itemData['item_id'],
                    'quantity' => $itemData['quantity'],
                    'unit_cost' => $itemData['unit_cost'],
                    'total_cost' => $totalCost,
                    'remaining_qty' => $itemData['quantity'],
                ]);
            }

            $grn->update([
                'total_amount' => $totalAmount,
                'balance_amount' => $totalAmount,
            ]);
        });

        return response()->json(['message' => 'GRN created successfully'], 201);
    }

    public function show(Grn $grn)
    {
        $grn->load(['supplier', 'creator', 'grnItems.item']);
        
        return response()->json($grn);
    }

    public function update(Request $request, Grn $grn)
    {
        $validator = Validator::make($request->all(), [
            'supplier_id' => 'sometimes|exists:suppliers,id',
            'grn_date' => 'sometimes|date',
            'remarks' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $grn->update($request->only(['supplier_id', 'grn_date', 'remarks']));
        
        return response()->json(['message' => 'GRN updated successfully', 'grn' => $grn]);
    }

    public function destroy(Grn $grn)
    {
        // Check if any items have been sold
        foreach ($grn->grnItems as $grnItem) {
            if ($grnItem->saleItemGrnReferences()->count() > 0) {
                return response()->json(['error' => 'Cannot delete GRN as items have already been sold'], 422);
            }
        }

        DB::transaction(function () use ($grn) {
            $grn->grnItems()->delete();
            $grn->delete();
        });
        
        return response()->json(['message' => 'GRN deleted successfully']);
    }

    public function addItems(Request $request, Grn $grn)
    {
        $validator = Validator::make($request->all(), [
            'items' => 'required|array|min:1',
            'items.*.item_id' => 'required|exists:items,id',
            'items.*.quantity' => 'required|numeric|min:0.001',
            'items.*.unit_cost' => 'required|numeric|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        DB::transaction(function () use ($request, $grn) {
            $additionalAmount = 0;

            foreach ($request->items as $itemData) {
                $totalCost = $itemData['quantity'] * $itemData['unit_cost'];
                $additionalAmount += $totalCost;

                GrnItem::create([
                    'grn_id' => $grn->id,
                    'item_id' => $itemData['item_id'],
                    'quantity' => $itemData['quantity'],
                    'unit_cost' => $itemData['unit_cost'],
                    'total_cost' => $totalCost,
                    'remaining_qty' => $itemData['quantity'],
                ]);
            }

            $grn->update([
                'total_amount' => $grn->total_amount + $additionalAmount,
                'balance_amount' => $grn->balance_amount + $additionalAmount,
            ]);
        });

        return response()->json(['message' => 'Items added to GRN successfully']);
    }

    public function getAvailableItems(Grn $grn)
    {
        $items = $grn->grnItems()
            ->where('remaining_qty', '>', 0)
            ->with('item')
            ->get();
        
        return response()->json($items);
    }

    public function getUnpaidGrns(Request $request)
    {
        $query = Grn::with('supplier')
            ->where('payment_status', '!=', 'paid');
        
        if ($request->supplier_id) {
            $query->where('supplier_id', $request->supplier_id);
        }
        
        $grns = $query->orderBy('grn_date')->get(['id', 'grn_number', 'grn_date', 'total_amount', 'paid_amount', 'balance_amount', 'supplier_id']);
        
        return response()->json($grns);
    }

    public function summary(Request $request)
    {
        $query = Grn::query();
        
        if ($request->start_date && $request->end_date) {
            $query->whereBetween('grn_date', [$request->start_date, $request->end_date]);
        }
        
        if ($request->supplier_id) {
            $query->where('supplier_id', $request->supplier_id);
        }

        $summary = [
            'total_grns' => $query->count(),
            'total_amount' => $query->sum('total_amount'),
            'total_paid' => $query->sum('paid_amount'),
            'total_balance' => $query->sum('balance_amount'),
            'unpaid_count' => $query->where('payment_status', 'unpaid')->count(),
            'partial_count' => $query->where('payment_status', 'partial')->count(),
            'paid_count' => $query->where('payment_status', 'paid')->count(),
        ];
        
        return response()->json($summary);
    }
}