@extends('layouts.app')

@section('title', 'Suppliers')
@section('pageTitle', 'Suppliers')

@section('content')
<form action="{{ route('suppliers.store') }}" method="POST" class="mb-4">
    @csrf
    <div class="card">
        <div class="card-header">Add New Supplier</div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-3">
                    <input type="text" class="form-control" name="name" placeholder="Supplier Name" required>
                </div>
                <div class="col-md-3">
                    <input type="text" class="form-control" name="phone" placeholder="Phone">
                </div>
                <div class="col-md-3">
                    <input type="email" class="form-control" name="email" placeholder="Email">
                </div>
                <div class="col-md-2">
                    <input type="number" class="form-control" name="opening_balance" placeholder="Opening Balance" step="0.01" value="0">
                </div>
                <div class="col-md-1">
                    <button type="submit" class="btn btn-primary w-100">Add</button>
                </div>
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
                        <th>Name</th>
                        <th>Phone</th>
                        <th>Email</th>
                        <th>Balance</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($suppliers as $supplier)
                    <tr>
                        <td>{{ $supplier->name }}</td>
                        <td>{{ $supplier->phone ?? '-' }}</td>
                        <td>{{ $supplier->email ?? '-' }}</td>
                        <td>{{ number_format($supplier->balance, 2) }}</td>
                        <td>
                            <form action="{{ route('suppliers.destroy', $supplier) }}" method="POST" class="d-inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this supplier?')">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="5" class="text-center">No suppliers found</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection