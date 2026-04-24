@extends('layouts.app')

@section('title', 'Dashboard')
@section('pageTitle', 'Dashboard')

@section('content')
<div class="row mb-4">
    <div class="col-md-3">
        <div class="stat-card bg-primary">
            <div class="d-flex justify-content-between">
                <div>
                    <div class="stat-value">{{ $salesToday->count() }}</div>
                    <div>Today's Sales</div>
                </div>
                <i class="bi bi-cart-check" style="font-size: 2.5rem; opacity: 0.8;"></i>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card bg-success">
            <div class="d-flex justify-content-between">
                <div>
                    <div class="stat-value">{{ number_format($salesToday->sum('total_amount'), 2) }}</div>
                    <div>Sales Amount</div>
                </div>
                <i class="bi bi-currency-dollar" style="font-size: 2.5rem; opacity: 0.8;"></i>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card bg-info">
            <div class="d-flex justify-content-between">
                <div>
                    <div class="stat-value">{{ number_format($receivables, 2) }}</div>
                    <div>Receivables</div>
                </div>
                <i class="bi bi-person-check" style="font-size: 2.5rem; opacity: 0.8;"></i>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card bg-warning">
            <div class="d-flex justify-content-between">
                <div>
                    <div class="stat-value">{{ number_format($payables, 2) }}</div>
                    <div>Payables</div>
                </div>
                <i class="bi bi-credit-card" style="font-size: 2.5rem; opacity: 0.8;"></i>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <i class="bi bi-cart-check"></i> Recent Sales
            </div>
            <div class="card-body">
                @if($recentSales->count() > 0)
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Invoice</th>
                                <th>Customer</th>
                                <th>Amount</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($recentSales as $sale)
                            <tr>
                                <td>
                                    <a href="{{ route('receipts.print', $sale) }}" target="_blank">{{ $sale->invoice_number }}</a>
                                </td>
                                <td>{{ $sale->customer->name ?? 'Walk-in' }}</td>
                                <td>{{ number_format($sale->total_amount, 2) }}</td>
                                <td>
                                    <span class="status-badge status-{{ $sale->payment_status }}">
                                        {{ ucfirst($sale->payment_status) }}
                                    </span>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @else
                <p class="text-muted text-center">No recent sales</p>
                @endif
            </div>
        </div>
    </div>
    
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <i class="bi bi-box-seam"></i> Recent GRNs
            </div>
            <div class="card-body">
                @if($recentGrns->count() > 0)
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>GRN</th>
                                <th>Supplier</th>
                                <th>Amount</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($recentGrns as $grn)
                            <tr>
                                <td>{{ $grn->grn_number }}</td>
                                <td>{{ $grn->supplier->name }}</td>
                                <td>{{ number_format($grn->total_amount, 2) }}</td>
                                <td>
                                    <span class="status-badge status-{{ $grn->payment_status }}">
                                        {{ ucfirst($grn->payment_status) }}
                                    </span>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @else
                <p class="text-muted text-center">No recent GRNs</p>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection