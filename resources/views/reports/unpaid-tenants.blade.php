@extends('layouts.master', ['title' => 'Unpaid rent'])

@section('content')
    <div class="page-head">
        <div><h1>Unpaid rent</h1><p class="subtle">Outstanding balances by billing month.</p></div>
        <a class="btn desk-secondary" href="{{ route('invoices.index', ['unpaid' => 1]) }}">View outstanding bills</a>
    </div>
    <section class="card">
        <form class="desk-form" method="get">
            <label>Billing month <input class="input" type="month" name="month" value="{{ $month }}" required></label>
            <button class="btn">Apply filter</button>
        </form>
        <div class="table-wrap"><table class="table">
            <thead><tr><th>Invoice</th><th>Tenant</th><th>Room / bed</th><th>Due date</th><th>Balance</th></tr></thead>
            <tbody>
                @forelse ($rows as $row)
                    <tr>
                        <td><a href="{{ route('invoices.show', $row->invoiceId) }}">#{{ $row->invoiceId }}</a></td>
                        <td>{{ $row->tenantName }}</td><td>{{ $row->roomBed }}</td>
                        <td>{{ $row->dueDate }}</td><td>₱{{ number_format($row->balanceCents / 100, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5">No outstanding balances for {{ $month }}.</td></tr>
                @endforelse
            </tbody>
        </table></div>
    </section>
@endsection
