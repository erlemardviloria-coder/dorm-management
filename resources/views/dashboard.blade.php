@extends('layouts.master', ['title' => 'Overview'])

@section('content')
    <div class="page-head">
        <div><h1>Overview</h1><p class="subtle">Occupancy, collections, and outstanding rent.</p></div>
        <a class="btn" href="{{ route('desk.index') }}">Open front desk</a>
    </div>

    <dl class="cards">
        <div class="card metric"><dt>Occupied beds</dt><dd>{{ $occupied }} <small>/ {{ $beds }}</small></dd></div>
        <div class="card metric"><dt>Available beds</dt><dd>{{ max(0, $beds - $occupied) }}</dd></div>
        <div class="card metric"><dt>Collected this month</dt><dd>₱{{ number_format($collections / 100, 2) }}</dd></div>
        <div class="card metric"><dt>Outstanding rent</dt><dd>₱{{ number_format($unpaid / 100, 2) }}</dd></div>
    </dl>

    <div class="dashboard-grid">
        <section class="card">
            <div class="section-head"><h2>Bed occupancy</h2><strong>{{ $occupancyPercent }}%</strong></div>
            <meter min="0" max="100" value="{{ min(100, $occupancyPercent) }}" aria-label="Bed occupancy">{{ $occupancyPercent }}%</meter>
            <p class="subtle">{{ $occupied }} occupied · {{ max(0, $beds - $occupied) }} available</p>
        </section>
        <section class="card">
            <h2>Rent and collections</h2>
            <div class="quick-actions">
                <a href="{{ route('invoices.index', ['unpaid' => 1]) }}">Review outstanding bills</a>
                <a href="{{ route('reports.index') }}">View collection reports</a>
            </div>
        </section>
    </div>
@endsection
