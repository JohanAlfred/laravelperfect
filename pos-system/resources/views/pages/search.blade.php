@extends('layouts.app')

@section('title', 'Invoice Search')
@section('pageTitle', 'Invoice Search')

@section('content')
<form action="{{ route('search') }}" method="GET">
    <div class="card mb-4">
        <div class="card-header">Search Invoices</div>
        <div class="card-body">
            <div class="row mb-3">
                <div class="col-md-3">
                    <label>Invoice Number</label>
                    <input type="text" class="form-control" name="invoice_number" placeholder="INV00001" value="{{ request('invoice_number') }}">
                </div>
                <div class="col-md-3">
                    <label>Customer</label>
                    <input type="text" class="form-control" name="customer_name" placeholder="Customer name" value="{{ request('customer_name') }}">
                </div>
                <div class="col-md-3">
                    <label>Start Date</label>
                    <input type="date" class="form-control" name="start_date" value="{{ request('start_date') }}">
                </div>
                <div class="col-md-3">
                    <label>End Date</label>
                    <input type="date" class="form-control" name="end_date" value="{{ request('end_date') }}">
                </div>
            </div>
            <div class="mb-3">
                <button type="submit" class="btn btn-primary">Search</button>
                <a href="{{ route('search') }}" class="btn btn-secondary">Clear</a>
            </div>
        </div>
    </div>
</form>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Invoice #</th>
                        <th>Date</th>
                        <th>Customer</th>
                        <th>Total</th>
                        <th>Paid</th>
                        <th>Balance</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($sales as $sale)
                    <tr>
                        <td>{{ $sale->invoice_number }}</td>
                        <td>{{ $sale->sale_date }}</td>
                        <td>{{ $sale->customer?->name ?? 'Walk-in' }}</td>
                        <td>{{ number_format($sale->total_amount, 2) }}</td>
                        <td>{{ number_format($sale->paid_amount, 2) }}</td>
                        <td>{{ number_format($sale->balance_amount, 2) }}</td>
                        <td>
                            <span class="status-badge status-{{ $sale->payment_status }}">
                                {{ ucfirst($sale->payment_status) }}
                            </span>
                        </td>
                        <td>
                            <a href="{{ route('receipts.print', $sale) }}" class="btn btn-sm btn-outline-primary" target="_blank">
                                <i class="bi bi-printer"></i>
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="8" class="text-center">No results found</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $sales->links() }}
    </div>
</div>
@endsection