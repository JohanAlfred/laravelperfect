@extends('layouts.app')

@section('title', 'New Invoice')
@section('pageTitle', 'Billing')

@section('content')
<form action="{{ route('billing.store') }}" method="POST" id="billing-form">
    @csrf
    <div class="card mb-4">
        <div class="card-header">
            <div class="d-flex justify-content-between">
                <span><i class="bi bi-cart-plus"></i> New Invoice</span>
                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="document.getElementById('billing-form').reset()">Clear</button>
            </div>
        </div>
        <div class="card-body">
            <div class="row mb-3">
                <div class="col-md-3">
                    <label class="form-label required">Customer</label>
                    <select class="form-select" name="customer_id" id="billing-customer">
                        <option value="">Walk-in Customer</option>
                        @foreach($customers as $customer)
                        <option value="{{ $customer->id }}">{{ $customer->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label required">Date</label>
                    <input type="date" class="form-control" name="sale_date" value="{{ date('Y-m-d') }}" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label required">Payment Type</label>
                    <select class="form-select" name="payment_type" id="billing-payment-type" onchange="togglePaidAmount()">
                        <option value="cash">Cash</option>
                        <option value="credit">Credit</option>
                        <option value="partial">Partial</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Paid Amount</label>
                    <input type="number" class="form-control" name="paid_amount" id="paid-amount" value="0" step="0.01">
                </div>
            </div>
            
            <div class="card mb-3">
                <div class="card-header">
                    <div class="d-flex justify-content-between">
                        <span>Items</span>
                        <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addItemModal">
                            <i class="bi bi-plus"></i> Add Item
                        </button>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-bordered mb-0" id="billing-items-table">
                            <thead>
                                <tr>
                                    <th>Item</th>
                                    <th width="100">Qty</th>
                                    <th width="120">Price</th>
                                    <th width="100">Discount</th>
                                    <th width="120">Total</th>
                                    <th width="50"></th>
                                </tr>
                            </thead>
                            <tbody id="billing-items-body">
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">Bill Discount</div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <select class="form-select" name="discount_type" id="billing-discount-type" onchange="calculateTotals()">
                                        <option value="">No Discount</option>
                                        <option value="percentage">Percentage</option>
                                        <option value="fixed">Fixed Amount</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <input type="number" class="form-control" name="discount_value" id="billing-discount-value" value="0" step="0.01" onchange="calculateTotals()">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-body text-end">
                            <div class="mb-2">
                                <strong>Subtotal:</strong>
                                <span id="billing-subtotal" class="ms-2">0.00</span>
                            </div>
                            <div class="mb-2">
                                <strong>Discount:</strong>
                                <span id="billing-discount" class="ms-2">0.00</span>
                            </div>
                            <div class="h4">
                                <strong>Total:</strong>
                                <span id="billing-total" class="ms-2">0.00</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="mt-3 text-end">
                <button type="submit" class="btn btn-success btn-lg">
                    <i class="bi bi-check-lg"></i> Save Invoice
                </button>
            </div>
        </div>
    </div>
</form>

<!-- Add Item Modal -->
<div class="modal fade" id="addItemModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add Item to Invoice</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label required">Item</label>
                    <select class="form-select" id="modal-item">
                        @foreach($items as $item)
                        <option value="{{ $item->id }}" data-price="{{ $item->selling_price }}" data-name="{{ $item->name }}">
                            {{ $item->name }} ({{ $item->sku }})
                        </option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label required">Quantity</label>
                    <input type="number" class="form-control" id="modal-qty" value="1" step="0.001" min="0.001">
                </div>
                <div class="mb-3">
                    <label class="form-label required">Unit Price</label>
                    <input type="number" class="form-control" id="modal-price" step="0.01">
                </div>
                <div class="mb-3">
                    <label>Discount Type</label>
                    <select class="form-select" id="modal-discount-type">
                        <option value="">No Discount</option>
                        <option value="percentage">Percentage</option>
                        <option value="fixed">Fixed Amount</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label>Discount Value</label>
                    <input type="number" class="form-control" id="modal-discount-value" value="0" step="0.01">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="addItem()">Add</button>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
let billingItems = [];

function togglePaidAmount() {
    const paymentType = document.getElementById('billing-payment-type').value;
    document.getElementById('paid-amount').disabled = (paymentType === 'credit');
    if(paymentType === 'credit') {
        document.getElementById('paid-amount').value = 0;
    }
}

document.getElementById('modal-item').addEventListener('change', function() {
    const option = this.options[this.selectedIndex];
    document.getElementById('modal-price').value = option.dataset.price;
});

function addItem() {
    const select = document.getElementById('modal-item');
    const option = select.options[select.selectedIndex];
    
    const item = {
        id: select.value,
        name: option.dataset.name,
        quantity: parseFloat(document.getElementById('modal-qty').value),
        unit_price: parseFloat(document.getElementById('modal-price').value),
        discount_type: document.getElementById('modal-discount-type').value,
        discount_value: parseFloat(document.getElementById('modal-discount-value').value) || 0
    };
    
    let discountAmount = 0;
    if(item.discount_type === 'percentage') {
        discountAmount = (item.quantity * item.unit_price) * (item.discount_value / 100);
    } else if(item.discount_type === 'fixed') {
        discountAmount = item.discount_value;
    }
    item.discount_amount = discountAmount;
    item.total_price = (item.quantity * item.unit_price) - discountAmount;
    
    billingItems.push(item);
    renderItems();
    bootstrap.Modal.getInstance(document.getElementById('addItemModal')).hide();
    document.getElementById('modal-qty').value = 1;
    document.getElementById('modal-discount-value').value = 0;
}

function renderItems() {
    let html = '';
    billingItems.forEach((item, index) => {
        html += `<tr>
            <td>${item.name}<input type="hidden" name="items[${index}][item_id]" value="${item.id}"></td>
            <td><input type="number" class="form-control form-control-sm" name="items[${index}][quantity]" value="${item.quantity}" step="0.001" onchange="updateItem(${index}, 'quantity', this.value)"></td>
            <td><input type="number" class="form-control form-control-sm" name="items[${index}][unit_price]" value="${item.unit_price}" step="0.01" onchange="updateItem(${index}, 'unit_price', this.value)"></td>
            <td>${item.discount_type ? (item.discount_type === 'percentage' ? item.discount_value + '%' : item.discount_value) : '-'}</td>
            <td>${item.total_price.toFixed(2)}<input type="hidden" name="items[${index}][total_price]" value="${item.total_price}"></td>
            <td><button type="button" class="btn btn-sm btn-outline-danger" onclick="removeItem(${index})"><i class="bi bi-x"></i></button></td>
        </tr>`;
    });
    document.getElementById('billing-items-body').innerHTML = html || '<tr><td colspan="6" class="text-center">No items added</td></tr>';
    calculateTotals();
}

function updateItem(index, field, value) {
    billingItems[index][field] = parseFloat(value);
    if(field === 'quantity' || field === 'unit_price') {
        let discountAmount = 0;
        if(billingItems[index].discount_type === 'percentage') {
            discountAmount = (billingItems[index].quantity * billingItems[index].unit_price) * (billingItems[index].discount_value / 100);
        } else if(billingItems[index].discount_type === 'fixed') {
            discountAmount = billingItems[index].discount_value;
        }
        billingItems[index].discount_amount = discountAmount;
        billingItems[index].total_price = (billingItems[index].quantity * billingItems[index].unit_price) - discountAmount;
    }
    renderItems();
}

function removeItem(index) {
    billingItems.splice(index, 1);
    renderItems();
}

function calculateTotals() {
    let subtotal = 0;
    billingItems.forEach(item => subtotal += item.total_price);
    
    const discountType = document.getElementById('billing-discount-type').value;
    const discountValue = parseFloat(document.getElementById('billing-discount-value').value) || 0;
    let discount = 0;
    if(discountType === 'percentage') {
        discount = subtotal * (discountValue / 100);
    } else if(discountType === 'fixed') {
        discount = discountValue;
    }
    
    const total = subtotal - discount;
    
    document.getElementById('billing-subtotal').textContent = subtotal.toFixed(2);
    document.getElementById('billing-discount').textContent = discount.toFixed(2);
    document.getElementById('billing-total').textContent = total.toFixed(2);
}
</script>
@endsection