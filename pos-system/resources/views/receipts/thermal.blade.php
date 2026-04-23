<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Receipt - {{ $sale->invoice_number }}</title>
    <style>
        @media print {
            body { margin: 0; padding: 0; }
            .no-print { display: none !important; }
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Courier New', Courier, monospace;
            font-size: 12px;
            line-height: 1.2;
            width: 80mm;
            max-width: 80mm;
            margin: 0 auto;
            padding: 5mm;
        }
        
        .receipt {
            width: 100%;
        }
        
        .header {
            text-align: center;
            margin-bottom: 5mm;
        }
        
        .company-name {
            font-size: 16px;
            font-weight: bold;
            margin-bottom: 2mm;
        }
        
        .company-address {
            font-size: 10px;
            margin-bottom: 1mm;
        }
        
        .company-phone {
            font-size: 10px;
            margin-bottom: 3mm;
        }
        
        .divider {
            border-top: 1px dashed #000;
            margin: 3mm 0;
        }
        
        .invoice-info {
            margin-bottom: 3mm;
        }
        
        .invoice-number {
            font-weight: bold;
            font-size: 14px;
            margin-bottom: 2mm;
        }
        
        .invoice-date, .customer-info {
            font-size: 10px;
            margin-bottom: 1mm;
        }
        
        .items-table {
            width: 100%;
            margin-bottom: 3mm;
        }
        
        .items-header {
            font-weight: bold;
            border-bottom: 1px solid #000;
            padding-bottom: 2mm;
            margin-bottom: 2mm;
        }
        
        .item-row {
            margin-bottom: 2mm;
        }
        
        .item-name {
            font-weight: bold;
        }
        
        .item-details {
            padding-left: 3mm;
            font-size: 10px;
        }
        
        .item-qty, .item-price, .item-total {
            display: inline-block;
        }
        
        .item-qty {
            width: 25%;
        }
        
        .item-price {
            width: 30%;
            text-align: right;
        }
        
        .item-total {
            width: 35%;
            text-align: right;
            float: right;
        }
        
        .totals {
            margin-top: 3mm;
        }
        
        .subtotal-row, .discount-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 1mm;
            font-size: 11px;
        }
        
        .total-row {
            font-weight: bold;
            font-size: 14px;
            border-top: 1px solid #000;
            padding-top: 2mm;
            margin-top: 2mm;
        }
        
        .payments-section {
            margin-top: 3mm;
        }
        
        .payments-title {
            font-weight: bold;
            margin-bottom: 2mm;
        }
        
        .payment-row {
            font-size: 10px;
            margin-bottom: 1mm;
        }
        
        .payment-method, .payment-amount {
            display: inline-block;
        }
        
        .payment-method {
            width: 60%;
        }
        
        .payment-amount {
            width: 40%;
            text-align: right;
            float: right;
        }
        
        .balance-row {
            font-weight: bold;
            font-size: 14px;
            border-top: 1px dashed #000;
            margin-top: 3mm;
            padding-top: 2mm;
        }
        
        .footer {
            text-align: center;
            margin-top: 5mm;
            font-size: 10px;
        }
        
        .print-button {
            margin-bottom: 10px;
            padding: 10px 20px;
            background: #007bff;
            color: white;
            border: none;
            cursor: pointer;
            font-size: 14px;
        }
        
        .print-button:hover {
            background: #0056b3;
        }
        
        .action-buttons {
            margin-bottom: 10px;
            display: flex;
            gap: 10px;
        }
        
        .action-btn {
            padding: 8px 16px;
            background: #6c757d;
            color: white;
            border: none;
            cursor: pointer;
            font-size: 12px;
            text-decoration: none;
        }
        
        .action-btn:hover {
            background: #545b62;
        }
    </style>
</head>
<body>
    <div class="no-print" style="margin-bottom: 10px;">
        <button class="print-button" onclick="window.print()">🖨️ Print Receipt</button>
        <div class="action-buttons">
            <a href="{{ route('receipts.search') }}" class="action-btn">🔍 Search</a>
            <a href="{{ url('/') }}" class="action-btn">🏠 Home</a>
        </div>
    </div>
    
    <div class="receipt">
        <div class="header">
            <div class="company-name">{{ $company['name'] }}</div>
            <div class="company-address">{{ $company['address'] }}</div>
            <div class="company-phone">{{ $company['phone'] }}</div>
        </div>
        
        <div class="divider"></div>
        
        <div class="invoice-info">
            <div class="invoice-number">INV: {{ $sale->invoice_number }}</div>
            <div class="invoice-date">Date: {{ $sale->sale_date->format('d-m-Y') }}</div>
            @if($sale->customer)
            <div class="customer-info">Customer: {{ $sale->customer->name }}</div>
            @endif
        </div>
        
        <div class="divider"></div>
        
        <div class="items-section">
            <div class="items-header">
                <span style="width: 40%; display: inline-block;">Item</span>
                <span style="width: 20%; display: inline-block; text-align: center;">Qty</span>
                <span style="width: 40%; display: inline-block; text-align: right;">Total</span>
            </div>
            
            @foreach($sale->saleItems as $item)
            <div class="item-row">
                <div class="item-name">{{ $item->item->name }}</div>
                <div class="item-details">
                    <span style="width: 40%; display: inline-block;">{{ number_format($item->quantity, 3) }} x {{ number_format($item->unit_price, 2) }}</span>
                    <span style="width: 60%; display: inline-block; text-align: right;">{{ number_format($item->total_price, 2) }}</span>
                    @if($item->discount_amount > 0)
                    <div style="font-size: 9px; color: #666;">
                        Discount: -{{ number_format($item->discount_amount, 2) }}
                    </div>
                    @endif
                </div>
            </div>
            @endforeach
        </div>
        
        <div class="divider"></div>
        
        <div class="totals">
            <div class="subtotal-row">
                <span>Subtotal:</span>
                <span>{{ number_format($sale->subtotal, 2) }}</span>
            </div>
            
            @if($sale->discount_amount > 0)
            <div class="discount-row">
                <span>Discount{{ $sale->discount_type === 'percentage' ? ' (' . $sale->discount_value . '%)' : '' }}:</span>
                <span>-{{ number_format($sale->discount_amount, 2) }}</span>
            </div>
            @endif
            
            <div class="total-row">
                <span>TOTAL:</span>
                <span>{{ number_format($sale->total_amount, 2) }}</span>
            </div>
        </div>
        
        @if($sale->payments->count() > 0)
        <div class="payments-section">
            <div class="divider"></div>
            
            <div class="payments-title">PAYMENTS:</div>
            
            @foreach($sale->payments as $payment)
            <div class="payment-row">
                <span style="width: 60%; display: inline-block;">
                    {{ $payment->payment_date->format('d-m-Y') }} - {{ ucfirst($payment->payment_method) }}
                </span>
                <span style="width: 40%; display: inline-block; text-align: right;">
                    {{ number_format($payment->allocated_amount, 2) }}
                </span>
            </div>
            @endforeach
        </div>
        @endif
        
        @if($sale->balance_amount > 0)
        <div class="balance-row">
            <span>BALANCE:</span>
            <span>{{ number_format($sale->balance_amount, 2) }}</span>
        </div>
        @endif
        
        <div class="footer">
            <div class="divider"></div>
            <div>Thank you for your business!</div>
            <div>Please come again</div>
        </div>
    </div>
</body>
</html>