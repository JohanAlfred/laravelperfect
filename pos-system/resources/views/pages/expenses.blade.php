@extends('layouts.app')

@section('title', 'Expenses')
@section('pageTitle', 'Expenses')

@section('content')
<form action="{{ route('expenses.store') }}" method="POST" class="mb-4">
    @csrf
    <div class="card">
        <div class="card-header">
            <span><i class="bi bi-receipt"></i> New Expense</span>
        </div>
        <div class="card-body">
            <div class="row mb-3">
                <div class="col-md-3">
                    <label class="form-label required">Category</label>
                    <select class="form-select" name="category_id" required>
                        @foreach($categories as $category)
                        <option value="{{ $category->id }}">{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label required">Date</label>
                    <input type="date" class="form-control" name="expense_date" value="{{ date('Y-m-d') }}" required>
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
            <div class="row">
                <div class="col-md-6">
                    <label class="form-label">Description</label>
                    <textarea class="form-control" name="description" rows="2"></textarea>
                </div>
                <div class="col-md-2">
                    <label>&nbsp;</label>
                    <button type="submit" class="btn btn-success w-100">Save</button>
                </div>
            </div>
        </div>
    </div>
</form>
@endsection