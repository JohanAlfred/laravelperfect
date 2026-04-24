@extends('layouts.app')

@section('title', 'Cheques')
@section('pageTitle', 'Cheques')

@section('content')
<ul class="nav nav-tabs mb-3">
    <li class="nav-item">
        <a class="nav-link {{ request('type', 'incoming') === 'incoming' ? 'active' : '' }}" href="{{ route('cheques.index', ['type' => 'incoming']) }}">Incoming Cheques</a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ request('type') === 'outgoing' ? 'active' : '' }}" href="{{ route('cheques.index', ['type' => 'outgoing']) }}">Outgoing Cheques</a>
    </li>
</ul>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Cheque #</th>
                        <th>Bank</th>
                        <th>Amount</th>
                        <th>Date</th>
                        <th>Customer/Supplier</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($cheques as $cheque)
                    <tr>
                        <td>{{ $cheque->cheque_number }}</td>
                        <td>{{ $cheque->bank_name }}</td>
                        <td>{{ number_format($cheque->amount, 2) }}</td>
                        <td>{{ $cheque->cheque_date }}</td>
                        <td>{{ $cheque->customer?->name ?? $cheque->supplier?->name ?? '-' }}</td>
                        <td>
                            <span class="status-badge status-{{ $cheque->status }}">{{ $cheque->status }}</span>
                        </td>
                        <td>
                            <form action="{{ route('cheques.update', $cheque) }}" method="POST" class="d-inline">
                                @csrf
                                @method('PUT')
                                <select name="status" class="form-select form-select-sm" style="width:auto" onchange="this.form.submit()">
                                    <option value="pending" {{ $cheque->status === 'pending' ? 'selected' : '' }}>Pending</option>
                                    <option value="cleared" {{ $cheque->status === 'cleared' ? 'selected' : '' }}>Cleared</option>
                                    <option value="bounced" {{ $cheque->status === 'bounced' ? 'selected' : '' }}>Bounced</option>
                                    <option value="cancelled" {{ $cheque->status === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                                </select>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="7" class="text-center">No cheques found</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection