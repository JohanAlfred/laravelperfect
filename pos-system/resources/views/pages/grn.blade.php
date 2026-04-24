@extends('layouts.app')

@section('title', 'GRN (Purchase)')
@section('pageTitle', 'GRN (Purchase)')

@section('content')
<form action="{{ route('grn.store') }}" method="POST" id="grn-form">
    @csrf
    <div class="card mb-4">
        <div class="card-header">
            <div class="d-flex justify-content-between">
                <span><i class="bi bi-plus-circle"></i> New GRN</span>
                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="document.getElementById('grn-form').reset()">Clear</button>
            </div>
        </div>
        <div class="card-body">
            <div class="row mb-3">
                <div class="col-md-3">
                    <label class="form-label required">Supplier</label>
                    <select class="form-select" name="supplier_id" required>
                        @foreach($suppliers as $supplier)
                        <option value="{{ $supplier->id }}">{{ $supplier->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label required">Date</label>
                    <input type="date" class="form-control" name="grn_date" value="{{ date('Y-m-d') }}" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label required">Payment Type</label>
                    <select class="form-select" name="payment_status" id="grn-payment-type" onchange="togglePaidAmount()">
                        <option value="unpaid">Credit</option>
                        <option value="partial">Partial</option>
                        <option value="paid">Cash</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Paid Amount</label>
                    <input type="number" class="form-control" name="paid_amount" id="grn-paid-amount" value="0" step="0.01">
                </div>
            </div>
            
            <div class="card mb-3">
                <div class="card-header">
                    <div class="d-flex justify-content-between">
                        <span>Items</span>
                        <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addGrnItemModal">
                            <i class="bi bi-plus"></i> Add Item
                        </button>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-bordered mb-0" id="grn-items-table">
                            <thead>
                                <tr>
                                    <th>Item</th>
                                    <th width="120">Quantity</th>
                                    <th width="120">Unit Cost</th>
                                    <th width="120">Total</th>
                                    <th width="50"></th>
                                </tr>
                            </thead>
                            <tbody id="grn-items-body">
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            
            <div class="row mb-3">
                <div class="col-md-6">
                    <label class="form-label">Remarks</label>
                    <textarea class="form-control" name="remarks" rows="2"></textarea>
                </div>
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-body text-end">
                            <strong>Total:</strong>
                            <span id="grn-total" class="ms-2 h4">0.00</span>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="mt-3 text-end">
                <button type="submit" class="btn btn-success btn-lg">
                    <i class="bi bi-check-lg"></i> Save GRN
                </button>
            </div>
        </div>
    </div>
</form>

<!-- Add GRN Item Modal -->
<div class="modal fade" id="addGrnItemModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add Item to GRN</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label required">Item</label>
                    <select class="form-select" id="grn-modal-item">
                        @foreach($items as $item)
                        <option value="{{ $item->id }}" data-cost="{{ $item->cost_price }}" data-name="{{ $item->name }}">
                            {{ $item->name }} ({{ $item->sku }})
                        </option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label required">Quantity</label>
                    <input type="number" class="form-control" id="grn-modal-qty" value="1" step="0.001" min="0.001">
                </div>
                <div class="mb-3">
                    <label class="form-label required">Unit Cost</label>
                    <input type="number" class="form-control" id="grn-modal-cost" step="0.01">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="addGrnItem()">Add</button>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
let grnItems = [];

document.getElementById('grn-modal-item').addEventListener('change', function() {
    const option = this.options[this.selectedIndex];
    document.getElementById('grn-modal-cost').value = option.dataset.cost;
});

function togglePaidAmount() {
    const paymentType = document.getElementById('grn-payment-type').value;
    document.getElementById('grn-paid-amount').disabled = (paymentType === 'unpaid');
    if(paymentType === 'unpaid') {
        document.getElementById('grn-paid-amount').value = 0;
    }
}

function addGrnItem() {
    const select = document.getElementById('grn-modal-item');
    const option = select.options[select.selectedIndex];
    
    const qty = parseFloat(document.getElementById('grn-modal-qty').value);
    const cost = parseFloat(document.getElementById('grn-modal-cost').value);
    
    grnItems.push({
        id: select.value,
        name: option.dataset.name,
        quantity: qty,
        unit_cost: cost,
        total_cost: qty * cost
    });
    
    renderGrnItems();
    bootstrap.Modal.getInstance(document.getElementById('addGrnItemModal')).hide();
    document.getElementById('grn-modal-qty').value = 1;
}

function renderGrnItems() {
    let html = '';
    let total = 0;
    grnItems.forEach((item, index) => {
        total += item.total_cost;
        html += `<tr>
            <td>${item.name}<input type="hidden" name="items[${index}][item_id]" value="${item.id}"></td>
            <td><input type="number" class="form-control form-control-sm" name="items[${index}][quantity]" value="${item.quantity}" step="0.001" onchange="updateGrnItem(${index}, 'quantity', this.value)"></td>
            <td><input type="number" class="form-control form-control-sm" name="items[${index}][unit_cost]" value="${item.unit_cost}" step="0.01" onchange="updateGrnItem(${index}, 'unit_cost', this.value)"></td>
            <td>${item.total_cost.toFixed(2)}<input type="hidden" name="items[${index}][total_cost]" value="${item.total_cost}"></td>
            <td><button type="button" class="btn btn-sm btn-outline-danger" onclick="removeGrnItem(${index})"><i class="bi bi-x"></i></button></td>
        </tr>`;
    });
    document.getElementById('grn-items-body').innerHTML = html || '<tr><td colspan="5" class="text-center">No items added</td></tr>';
    document.getElementById('grn-total').textContent = total.toFixed(2);
}

function updateGrnItem(index, field, value) {
    grnItems[index][field] = parseFloat(value);
    grnItems[index].total_cost = grnItems[index].quantity * grnItems[index].unit_cost;
    renderGrnItems();
}

function removeGrnItem(index) {
    grnItems.splice(index, 1);
    renderGrnItems();
}
</script>
@endsection