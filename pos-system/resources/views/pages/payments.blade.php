@extends('layouts.app')

@section('title', 'Customer Payments')
@section('pageTitle', 'Customer Payments')

@section('content')
<form action="{{ route('payments.store') }}" method="POST">
    @csrf
    <div class="card mb-4">
        <div class="card-header">
            <span><i class="bi bi-cash-stack"></i> New Customer Payment</span>
        </div>
        <div class="card-body">
            <div class="row mb-3">
                <div class="col-md-3">
                    <label class="form-label required">Customer</label>
                    <select class="form-select" name="customer_id" required onchange="loadUnpaidInvoices()">
                        <option value="">Select Customer</option>
                        @foreach($customers as $customer)
                        <option value="{{ $customer->id }}">{{ $customer->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label required">Date</label>
                    <input type="date" class="form-control" name="payment_date" value="{{ date('Y-m-d') }}" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label required">Amount</label>
                    <input type="number" class="form-control" name="amount" step="0.01" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label required">Method</label>
                    <select class="form-select" name="payment_method" required>
                        <option value="cash">Cash</option>
                        <option value="bank">Bank</option>
                        <option value="cheque">Cheque</option>
                    </select>
                </div>
            </div>
            
            <div class="card mb-3">
                <div class="card-header">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="auto-allocate" onchange="toggleAllocation()">
                        <label class="form-check-label" for="auto-allocate">Auto-allocate to oldest invoices</label>
                    </div>
                </div>
                <div class="card-body" id="manual-allocation" style="display:none;">
                    <div class="table-responsive">
                        <table class="table table-sm" id="allocation-table">
                            <thead>
                                <tr>
                                    <th>Invoice</th>
                                    <th>Balance</th>
                                    <th width="120">Amount</th>
                                </tr>
                            </thead>
                            <tbody id="allocation-body">
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            
            <div class="mt-3">
                <button type="submit" class="btn btn-success">
                    <i class="bi bi-check-lg"></i> Save Payment
                </button>
            </div>
        </div>
    </div>
</form>
@endsection

@section('scripts')
<script>
function toggleAllocation() {
    const auto = document.getElementById('auto-allocate').checked;
    document.getElementById('manual-allocation').style.display = auto ? 'none' : 'block';
}

async function loadUnpaidInvoices() {
    const customerId = document.querySelector('select[name="customer_id"]').value;
    if(!customerId) return;
    
    const response = await fetch(`/api/customers/${customerId}/unpaid-invoices`);
    const invoices = await response.json();
    
    let html = '';
    invoices.data?.forEach(inv => {
        html += `<tr>
            <td>${inv.invoice_number}<input type="hidden" name="allocations[${inv.id}][sale_id]" value="${inv.id}"></td>
            <td>${parseFloat(inv.balance_amount).toFixed(2)}</td>
            <td><input type="number" class="form-control form-control-sm" name="allocations[${inv.id}][amount]" value="0" step="0.01"></td>
        </tr>`;
    });
    document.getElementById('allocation-body').innerHTML = html;
}
</script>
@endsection