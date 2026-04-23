<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class SupplierController extends Controller
{
    public function index(Request $request)
    {
        $query = Supplier::query();
        
        if ($request->search) {
            $query->where('name', 'like', "%{$request->search}%")
                ->orWhere('phone', 'like', "%{$request->search}%")
                ->orWhere('email', 'like', "%{$request->search}%");
        }
        
        if ($request->has('is_active')) {
            $query->where('is_active', $request->is_active);
        }
        
        $suppliers = $query->orderBy('name')->paginate(20);
        
        return response()->json($suppliers);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'nullable|email',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'opening_balance' => 'nullable|numeric|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $supplier = Supplier::create($request->all());
        
        return response()->json(['message' => 'Supplier created successfully', 'supplier' => $supplier], 201);
    }

    public function show(Supplier $supplier)
    {
        $supplier->load(['grns' => function ($query) {
            $query->orderBy('grn_date', 'desc')->limit(10);
        }]);
        
        return response()->json($supplier);
    }

    public function update(Request $request, Supplier $supplier)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|string|max:255',
            'email' => 'nullable|email',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'opening_balance' => 'nullable|numeric|min:0',
            'is_active' => 'sometimes|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $supplier->update($request->all());
        
        return response()->json(['message' => 'Supplier updated successfully', 'supplier' => $supplier]);
    }

    public function destroy(Supplier $supplier)
    {
        $supplier->delete();
        
        return response()->json(['message' => 'Supplier deleted successfully']);
    }

    public function getActiveSuppliers()
    {
        $suppliers = Supplier::where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'phone']);
        
        return response()->json($suppliers);
    }

    public function getSupplierBalance(Supplier $supplier)
    {
        return response()->json([
            'balance' => $supplier->balance,
            'total_payable' => $supplier->totalPayable,
        ]);
    }

    public function getUnpaidGrns(Supplier $supplier)
    {
        $unpaidGrns = $supplier->grns()
            ->where('payment_status', '!=', 'paid')
            ->orderBy('grn_date')
            ->get(['id', 'grn_number', 'grn_date', 'total_amount', 'paid_amount', 'balance_amount']);
        
        return response()->json($unpaidGrns);
    }
}