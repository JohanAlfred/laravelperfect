@extends('layouts.app')

@section('title', 'Reports')
@section('pageTitle', 'Reports')

@section('content')
<form action="{{ route('reports.index') }}" method="GET">
    <div class="row mb-3">
        <div class="col-md-3">
            <label>Start Date</label>
            <input type="date" class="form-control" name="start_date" value="{{ request('start_date') }}">
        </div>
        <div class="col-md-3">
            <label>End Date</label>
            <input type="date" class="form-control" name="end_date" value="{{ request('end_date') }}">
        </div>
        <div class="col-md-2">
            <label>&nbsp;</label>
            <button type="submit" class="btn btn-primary d-block w-100">Generate</button>
        </div>
    </div>
</form>

<div class="row">
    <div class="col-md-3">
        <div class="card">
            <div class="card-body text-center">
                <h5>Total Sales</h5>
                <h3>{{ number_format($salesReport['total_amount'] ?? 0, 2) }}</h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card">
            <div class="card-body text-center">
                <h5>Total Purchases</h5>
                <h3>{{ number_format($purchaseReport['total_amount'] ?? 0, 2) }}</h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card">
            <div class="card-body text-center">
                <h5>Total Expenses</h5>
                <h3>{{ number_format($expenseReport['total_amount'] ?? 0, 2) }}</h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card">
            <div class="card-body text-center">
                <h5>Net Profit</h5>
                <h3 class="{{ ($profitReport['net_profit'] ?? 0) >= 0 ? 'text-success' : 'text-danger' }}">
                    {{ number_format($profitReport['net_profit'] ?? 0, 2) }}
                </h3>
            </div>
        </div>
    </div>
</div>
@endsection