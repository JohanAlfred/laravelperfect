<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $query = Customer::query();
        
        if ($request->search) {
            $query->where('name', 'like', "%{$request->search}%")
                ->orWhere('phone', 'like', "%{$request->search}%")
                ->orWhere('email', 'like', "%{$request->search}%");
        }
        
        if ($request->has('is_active')) {
            $query->where('is_active', $request->is_active);
        }
        
        $customers = $query->orderBy('name')->paginate(20);
        
        return response()->json($customers);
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

        $customer = Customer::create($request->all());
        
        return response()->json(['message' => 'Customer created successfully', 'customer' => $customer], 201);
    }

    public function show(Customer $customer)
    {
        $customer->load(['sales' => function ($query) {
            $query->orderBy('sale_date', 'desc')->limit(10);
        }]);
        
        return response()->json($customer);
    }

    public function update(Request $request, Customer $customer)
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

        $customer->update($request->all());
        
        return response()->json(['message' => 'Customer updated successfully', 'customer' => $customer]);
    }

    public function destroy(Customer $customer)
    {
        $customer->delete();
        
        return response()->json(['message' => 'Customer deleted successfully']);
    }

    public function getActiveCustomers()
    {
        $customers = Customer::where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'phone']);
        
        return response()->json($customers);
    }

    public function getCustomerBalance(Customer $customer)
    {
        return response()->json([
            'balance' => $customer->balance,
            'total_receivable' => $customer->totalReceivable,
        ]);
    }

    public function getUnpaidInvoices(Customer $customer)
    {
        $unpaidInvoices = $customer->sales()
            ->where('payment_status', '!=', 'paid')
            ->orderBy('sale_date')
            ->get(['id', 'invoice_number', 'sale_date', 'total_amount', 'paid_amount', 'balance_amount']);
        
        return response()->json($unpaidInvoices);
    }
}