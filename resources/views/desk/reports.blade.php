@extends('layouts.master', ['title' => 'Reports'])

@section('content')
    <h1>Reports</h1>
    <form class="desk-form desk-section desk-no-print" method="get">
        <label>From <input class="input" type="date" name="from" value="{{ $from }}" required></label>
        <label>To <input class="input" type="date" name="to" value="{{ $to }}" required></label>
        <button class="btn">Apply dates</button>
        <button class="btn desk-secondary" type="button" onclick="window.print()">Print reports</button>
    </form>
    <p>{{ $from }} to {{ $to }}</p>
    <section class="card desk-section">
        <h2>Collections · ₱{{ number_format($collections->sum('total') / 100, 2) }}</h2>
        <div class="table-wrap"><table class="table">
            <thead><tr><th>Date</th><th>Payments</th><th>Total</th></tr></thead>
            <tbody>@forelse ($collections as $row)
                <tr><td>{{ $row->day }}</td><td>{{ $row->payment_count }}</td><td>₱{{ number_format($row->total / 100, 2) }}</td></tr>
            @empty<tr><td colspan="3">No payments in this period.</td></tr>@endforelse</tbody>
        </table></div>
    </section>
    <section class="card desk-section">
        <h2>Move-ins · {{ $admissions->sum('arrivals') }}</h2>
        <div class="table-wrap"><table class="table">
            <thead><tr><th>Room</th><th>Move-ins</th></tr></thead>
            <tbody>@forelse ($admissions as $row)
                <tr><td>{{ $row->room_number }}</td><td>{{ $row->arrivals }}</td></tr>
            @empty<tr><td colspan="2">No move-ins in this period.</td></tr>@endforelse</tbody>
        </table></div>
    </section>
@endsection
