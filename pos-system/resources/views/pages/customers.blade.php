@extends('layouts.app')

@section('title', 'Customers')
@section('pageTitle', 'Customers')

@section('content')
<form action="{{ route('customers.store') }}" method="POST" class="mb-4">
    @csrf
    <div class="card">
        <div class="card-header">Add New Customer</div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-3">
                    <input type="text" class="form-control" name="name" placeholder="Customer Name" required>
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
                    @forelse($customers as $customer)
                    <tr>
                        <td>{{ $customer->name }}</td>
                        <td>{{ $customer->phone ?? '-' }}</td>
                        <td>{{ $customer->email ?? '-' }}</td>
                        <td>{{ number_format($customer->balance, 2) }}</td>
                        <td>
                            <form action="{{ route('customers.destroy', $customer) }}" method="POST" class="d-inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this customer?')">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="5" class="text-center">No customers found</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection