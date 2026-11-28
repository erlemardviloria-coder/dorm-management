@extends('layouts.master', ['title' => 'Invoice #'.$invoice->id])

@section('content')
    <div class="page-head"><h1>Invoice #{{ $invoice->id }}</h1><a class="link" href="{{ route('invoices.index') }}">All rent bills</a></div>
    <section class="card">
        <h2>{{ $invoice->stay->tenant->full_name }}</h2>
        <p>{{ $invoice->billing_month }} · Due {{ $invoice->due_date->format('M d, Y') }}</p>
        <p>Total: ₱{{ number_format($invoice->total_cents / 100, 2) }}</p>
        <p>Paid: ₱{{ number_format($invoice->paid_cents / 100, 2) }}</p>
        <p>Balance: <strong>₱{{ number_format($invoice->balanceCents() / 100, 2) }}</strong></p>
        @include('invoices.mark-paid')
    </section>
    <section class="card desk-section">
        <h2>Payment history</h2>
        @forelse ($invoice->payments as $payment)
            <p>{{ $payment->paid_at }} · {{ ucfirst(str_replace('_', ' ', $payment->method)) }} · ₱{{ number_format($payment->amount_cents / 100, 2) }}</p>
        @empty
            <p>No payments recorded.</p>
        @endforelse
    </section>
@endsection
