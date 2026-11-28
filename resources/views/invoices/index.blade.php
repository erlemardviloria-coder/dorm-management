@extends('layouts.master', ['title' => 'Rent bills'])

@section('content')
    <div class="page-head">
        <h1>Rent bills</h1>
        <a class="btn" href="{{ route('invoices.index', request()->boolean('unpaid') ? [] : ['unpaid' => 1]) }}">{{ request()->boolean('unpaid') ? 'Show all bills' : 'Show outstanding only' }}</a>
    </div>
    <div class="card table-wrap"><table class="table">
        <thead><tr><th>Invoice</th><th>Tenant</th><th>Room / bed</th><th>Month</th><th>Balance</th><th>Status</th><th>Payment</th></tr></thead>
        <tbody>@forelse ($invoices as $invoice)
            <tr>
                <td><a href="{{ route('invoices.show', $invoice) }}">#{{ $invoice->id }}</a></td>
                <td>{{ $invoice->stay->tenant->full_name }}</td>
                <td>{{ $invoice->stay->bed->room->room_number }} / {{ $invoice->stay->bed->label }}</td>
                <td>{{ $invoice->billing_month }}</td><td>₱{{ number_format($invoice->balanceCents() / 100, 2) }}</td>
                @php($status = $invoice->balanceCents() === 0 ? 'paid' : $invoice->status()->value)
                <td><span class="badge badge-{{ $status }}">{{ ucfirst($status) }}</span></td>
                <td>@include('invoices.mark-paid')</td>
            </tr>
        @empty<tr><td colspan="7">No bills found.</td></tr>@endforelse</tbody>
    </table></div>
    {{ $invoices->links() }}
@endsection
