@extends('layouts.app')

@section('title', 'Items')
@section('pageTitle', 'Items')

@section('content')
<form action="{{ route('items.store') }}" method="POST" class="mb-4">
    @csrf
    <div class="card">
        <div class="card-header">
            <div class="d-flex justify-content-between">
                <span><i class="bi bi-box"></i> Add New Item</span>
            </div>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-2">
                    <input type="text" class="form-control" name="sku" placeholder="SKU" required>
                </div>
                <div class="col-md-3">
                    <input type="text" class="form-control" name="name" placeholder="Item Name" required>
                </div>
                <div class="col-md-2">
                    <input type="text" class="form-control" name="category" placeholder="Category">
                </div>
                <div class="col-md-2">
                    <input type="number" class="form-control" name="cost_price" placeholder="Cost Price" step="0.01" required>
                </div>
                <div class="col-md-2">
                    <input type="number" class="form-control" name="selling_price" placeholder="Selling Price" step="0.01" required>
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
                        <th>SKU</th>
                        <th>Name</th>
                        <th>Category</th>
                        <th>Cost Price</th>
                        <th>Selling Price</th>
                        <th>Stock</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($items as $item)
                    <tr>
                        <td>{{ $item->sku }}</td>
                        <td>{{ $item->name }}</td>
                        <td>{{ $item->category ?? '-' }}</td>
                        <td>{{ number_format($item->cost_price, 2) }}</td>
                        <td>{{ number_format($item->selling_price, 2) }}</td>
                        <td>{{ $item->current_stock }}</td>
                        <td>
                            <form action="{{ route('items.destroy', $item) }}" method="POST" class="d-inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this item?')">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="7" class="text-center">No items found</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection