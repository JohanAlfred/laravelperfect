<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SaleItemGrnReference;
use App\Models\GrnItem;
use App\Models\Item;
use App\Models\Customer;
use App\Models\EditedSalesLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;

class SaleController extends Controller
{
    public function index(Request $request)
    {
        $query = Sale::with(['customer', 'creator']);
        
        if ($request->search) {
            $query->where('invoice_number', 'like', "%{$request->search}%");
        }
        
        if ($request->customer_id) {
            $query->where('customer_id', $request->customer_id);
        }
        
        if ($request->start_date && $request->end_date) {
            $query->whereBetween('sale_date', [$request->start_date, $request->end_date]);
        }
        
        if ($request->payment_status) {
            $query->where('payment_status', $request->payment_status);
        }
        
        $sales = $query->orderBy('sale_date', 'desc')->orderBy('id', 'desc')->paginate(20);
        
        return response()->json($sales);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'customer_id' => 'nullable|exists:customers,id',
            'sale_date' => 'required|date',
            'items' => 'required|array|min:1',
            'items.*.item_id' => 'required|exists:items,id',
            'items.*.quantity' => 'required|numeric|min:0.001',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.discount_type' => 'nullable|in:percentage,fixed',
            'items.*.discount_value' => 'nullable|numeric|min:0',
            'discount_type' => 'nullable|in:percentage,fixed',
            'discount_value' => 'nullable|numeric|min:0',
            'payment_type' => 'required|in:cash,credit,partial',
            'paid_amount' => 'nullable|numeric|min:0',
            'remarks' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $sale = DB::transaction(function () use ($request) {
            $sale = Sale::create([
                'invoice_number' => Sale::generateInvoiceNumber(),
                'customer_id' => $request->customer_id,
                'sale_date' => $request->sale_date,
                'discount_type' => $request->discount_type,
                'discount_value' => $request->discount_value ?? 0,
                'payment_type' => $request->payment_type,
                'paid_amount' => $request->paid_amount ?? 0,
                'remarks' => $request->remarks,
                'created_by' => $request->user()->id ?? null,
            ]);

            $subtotal = 0;

            foreach ($request->items as $itemData) {
                $discountAmount = 0;
                if (isset($itemData['discount_type'])) {
                    if ($itemData['discount_type'] === 'percentage') {
                        $discountAmount = ($itemData['quantity'] * $itemData['unit_price']) * ($itemData['discount_value'] / 100);
                    } else {
                        $discountAmount = $itemData['discount_value'];
                    }
                }
                
                $lineTotal = ($itemData['quantity'] * $itemData['unit_price']) - $discountAmount;
                $subtotal += $lineTotal;

                $saleItem = SaleItem::create([
                    'sale_id' => $sale->id,
                    'item_id' => $itemData['item_id'],
                    'quantity' => $itemData['quantity'],
                    'unit_price' => $itemData['unit_price'],
                    'discount_type' => $itemData['discount_type'] ?? null,
                    'discount_value' => $itemData['discount_value'] ?? 0,
                    'discount_amount' => $discountAmount,
                    'total_price' => $lineTotal,
                ]);

                // Apply FIFO - deduct from oldest GRN batches first
                $this->applyFifoDeduction($saleItem, $itemData['item_id'], $itemData['quantity']);
            }

            $sale->subtotal = $subtotal;
            
            // Calculate discount
            $discountAmount = 0;
            if ($request->discount_type === 'percentage') {
                $discountAmount = $subtotal * ($request->discount_value / 100);
            } elseif ($request->discount_type === 'fixed') {
                $discountAmount = $request->discount_value;
            }
            $sale->discount_amount = $discountAmount;
            $sale->total_amount = $subtotal - $discountAmount;
            $sale->balance_amount = $sale->total_amount - $sale->paid_amount;
            
            // Update payment status
            if ($sale->balance_amount <= 0) {
                $sale->payment_status = 'paid';
            } elseif ($sale->paid_amount > 0) {
                $sale->payment_status = 'partial';
            } else {
                $sale->payment_status = 'unpaid';
            }
            
            $sale->save();
            
            return $sale;
        });

        return response()->json(['message' => 'Sale created successfully', 'sale' => $sale], 201);
    }

    private function applyFifoDeduction(SaleItem $saleItem, int $itemId, float $quantity): void
    {
        $remainingQty = $quantity;
        
        // Get available GRN items for this item, ordered by GRN date (FIFO)
        $grnItems = GrnItem::where('item_id', $itemId)
            ->where('remaining_qty', '>', 0)
            ->join('grns', 'grn_items.grn_id', '=', 'grns.id')
            ->orderBy('grns.grn_date')
            ->orderBy('grn_items.id')
            ->select('grn_items.*')
            ->get();
        
        foreach ($grnItems as $grnItem) {
            if ($remainingQty <= 0) break;
            
            $deductQty = min($remainingQty, $grnItem->remaining_qty);
            
            // Create reference record
            SaleItemGrnReference::create([
                'sale_item_id' => $saleItem->id,
                'grn_id' => $grnItem->grn_id,
                'grn_item_id' => $grnItem->id,
                'quantity' => $deductQty,
                'unit_cost' => $grnItem->unit_cost,
                'total_cost' => $deductQty * $grnItem->unit_cost,
            ]);
            
            // Deduct from GRN item
            $grnItem->deductQuantity($deductQty);
            $remainingQty -= $deductQty;
        }
        
        if ($remainingQty > 0) {
            // Not enough stock - this should be handled by validation, but log it
            \Log::warning("Insufficient stock for item {$itemId}. Short by: {$remainingQty}");
        }
    }

    public function show(Sale $sale)
    {
        $sale->load(['customer', 'creator', 'saleItems.item', 'saleItems.grnReferences.grn', 'editedSalesLogs.editor']);
        
        return response()->json($sale);
    }

    public function update(Request $request, Sale $sale)
    {
        $validator = Validator::make($request->all(), [
            'customer_id' => 'nullable|exists:customers,id',
            'sale_date' => 'sometimes|date',
            'discount_type' => 'nullable|in:percentage,fixed',
            'discount_value' => 'nullable|numeric|min:0',
            'payment_type' => 'sometimes|in:cash,credit,partial',
            'paid_amount' => 'nullable|numeric|min:0',
            'remarks' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $oldTotal = $sale->total_amount;
        $oldData = $sale->toJson();

        DB::transaction(function () use ($request, $sale) {
            $sale->update($request->only([
                'customer_id', 'sale_date', 'discount_type', 'discount_value', 
                'payment_type', 'paid_amount', 'remarks'
            ]));
            
            $sale->calculateTotals();
        });

        $newTotal = $sale->total_amount;
        $newData = $sale->toJson();
        
        $changes = "Total changed from {$oldTotal} to {$newTotal}";

        // Log the edit
        EditedSalesLog::create([
            'sale_id' => $sale->id,
            'old_total' => $oldTotal,
            'new_total' => $newTotal,
            'changes' => $changes,
            'old_data' => $oldData,
            'new_data' => $newData,
            'edited_by' => $request->user()->id ?? null,
        ]);

        return response()->json(['message' => 'Sale header updated successfully', 'sale' => $sale]);
    }

    public function updateItems(Request $request, Sale $sale)
    {
        $validator = Validator::make($request->all(), [
            'items' => 'required|array|min:1',
            'items.*.item_id' => 'required|exists:items,id',
            'items.*.quantity' => 'required|numeric|min:0.001',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.discount_type' => 'nullable|in:percentage,fixed',
            'items.*.discount_value' => 'nullable|numeric|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $oldTotal = $sale->total_amount;
        $oldData = $sale->load('saleItems')->toJson();

        DB::transaction(function () use ($request, $sale) {
            // Revert stock from all existing GRN references
            foreach ($sale->saleItems as $saleItem) {
                foreach ($saleItem->grnReferences as $ref) {
                    $ref->grnItem->addQuantity($ref->quantity);
                }
                $saleItem->grnReferences()->delete();
            }
            
            // Delete all existing sale items
            $sale->saleItems()->delete();
            
            // Create new sale items with FIFO
            $subtotal = 0;
            
            foreach ($request->items as $itemData) {
                $discountAmount = 0;
                if (isset($itemData['discount_type'])) {
                    if ($itemData['discount_type'] === 'percentage') {
                        $discountAmount = ($itemData['quantity'] * $itemData['unit_price']) * ($itemData['discount_value'] / 100);
                    } else {
                        $discountAmount = $itemData['discount_value'];
                    }
                }
                
                $lineTotal = ($itemData['quantity'] * $itemData['unit_price']) - $discountAmount;
                $subtotal += $lineTotal;

                $saleItem = SaleItem::create([
                    'sale_id' => $sale->id,
                    'item_id' => $itemData['item_id'],
                    'quantity' => $itemData['quantity'],
                    'unit_price' => $itemData['unit_price'],
                    'discount_type' => $itemData['discount_type'] ?? null,
                    'discount_value' => $itemData['discount_value'] ?? 0,
                    'discount_amount' => $discountAmount,
                    'total_price' => $lineTotal,
                ]);

                // Apply FIFO - deduct from oldest GRN batches first
                $this->applyFifoDeduction($saleItem, $itemData['item_id'], $itemData['quantity']);
            }

            $sale->subtotal = $subtotal;
            $sale->calculateTotals();
        });

        $newTotal = $sale->total_amount;
        $changes = "Items updated. Total changed from {$oldTotal} to {$newTotal}";

        EditedSalesLog::create([
            'sale_id' => $sale->id,
            'old_total' => $oldTotal,
            'new_total' => $newTotal,
            'changes' => $changes,
            'old_data' => $oldData,
            'new_data' => $sale->fresh()->toJson(),
            'edited_by' => $request->user()->id ?? null,
        ]);

        return response()->json(['message' => 'Sale items updated successfully', 'sale' => $sale->fresh()]);
    }

    public function destroy(Sale $sale)
    {
        DB::transaction(function () use ($sale) {
            // Revert stock from all GRN references
            foreach ($sale->saleItems as $saleItem) {
                foreach ($saleItem->grnReferences as $ref) {
                    $ref->grnItem->addQuantity($ref->quantity);
                }
                $saleItem->grnReferences()->delete();
            }
            
            // Delete sale items
            $sale->saleItems()->delete();
            
            // Delete log entries
            $sale->editedSalesLogs()->delete();
            
            // Delete payment allocations
            $sale->payments()->delete();
            
            $sale->delete();
        });
        
        return response()->json(['message' => 'Sale deleted successfully']);
    }

    public function removeItem(Sale $sale, SaleItem $saleItem)
    {
        $oldTotal = $sale->total_amount;

        DB::transaction(function () use ($sale, $saleItem) {
            // Revert stock for this item
            foreach ($saleItem->grnReferences as $ref) {
                $ref->grnItem->addQuantity($ref->quantity);
            }
            $saleItem->grnReferences()->delete();
            $saleItem->delete();
            
            $sale->calculateTotals();
        });

        $changes = "Removed item. Total changed from {$oldTotal} to {$sale->total_amount}";

        EditedSalesLog::create([
            'sale_id' => $sale->id,
            'old_total' => $oldTotal,
            'new_total' => $sale->total_amount,
            'changes' => $changes,
            'edited_by' => auth()->id() ?? null,
        ]);

        return response()->json(['message' => 'Item removed successfully']);
    }

    public function getUnpaidInvoices(Request $request)
    {
        $query = Sale::with('customer')
            ->where('payment_status', '!=', 'paid');
        
        if ($request->customer_id) {
            $query->where('customer_id', $request->customer_id);
        }
        
        $invoices = $query->orderBy('sale_date')->get(['id', 'invoice_number', 'sale_date', 'total_amount', 'paid_amount', 'balance_amount', 'customer_id']);
        
        return response()->json($invoices);
    }

    public function summary(Request $request)
    {
        $query = Sale::query();
        
        if ($request->start_date && $request->end_date) {
            $query->whereBetween('sale_date', [$request->start_date, $request->end_date]);
        }
        
        if ($request->customer_id) {
            $query->where('customer_id', $request->customer_id);
        }

        $summary = [
            'total_sales' => $query->count(),
            'total_amount' => $query->sum('total_amount'),
            'total_paid' => $query->sum('paid_amount'),
            'total_balance' => $query->sum('balance_amount'),
            'unpaid_count' => $query->where('payment_status', 'unpaid')->count(),
            'partial_count' => $query->where('payment_status', 'partial')->count(),
            'paid_count' => $query->where('payment_status', 'paid')->count(),
        ];
        
        return response()->json($summary);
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
        
        return response()->json($sales);
    }
}