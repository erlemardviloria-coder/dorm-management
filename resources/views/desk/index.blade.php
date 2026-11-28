@extends('layouts.master', ['title' => 'Front desk'])

@section('content')
    <h1>Front desk</h1>
    <section class="card desk-section">
        <h2>Move in a tenant</h2>
        @if ($rooms->isEmpty() || $tenants->isEmpty())
            <p>{{ $rooms->isEmpty() ? 'No rooms have an available bed.' : 'There are no tenants without an active stay.' }}</p>
            <a class="link" href="{{ route('records.index', $rooms->isEmpty() ? 'rooms' : 'tenants') }}">View records</a>
        @else
            <form class="desk-form" method="post" action="{{ route('desk.admit') }}">
                @csrf
                <label>Tenant
                    <select class="input" name="tenant_id" required>
                        <option value="">Select a tenant</option>
                        @foreach ($tenants as $tenant)
                            <option value="{{ $tenant->id }}" @selected(old('tenant_id') == $tenant->id)>{{ $tenant->full_name }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Room
                    <select class="input" name="room_id" required>
                        <option value="">Select a room</option>
                        @foreach ($rooms as $room)
                            <option value="{{ $room->id }}" @selected(old('room_id') == $room->id)>{{ $room->room_number }} · {{ $room->available }} available · ₱{{ number_format($room->monthly_rate_cents / 100, 2) }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Rent plan
                    <select class="input" name="plan">
                        <option value="standard">Standard</option>
                        <option value="scholar" @selected(old('plan') === 'scholar')>Scholar (10% off)</option>
                    </select>
                </label>
                <button class="btn">Move in and issue bill</button>
            </form>
        @endif
    </section>

    <section class="card desk-section">
        <div class="section-head">
            <h2>Stays</h2>
            <a class="link" href="{{ route('invoices.index') }}">Rent bills</a>
        </div>
        <form class="desk-form" method="get">
            <label>Tenant or room <input class="input" name="q" value="{{ request('q') }}"></label>
            <button class="btn">Search</button>
        </form>
        <div class="table-wrap"><table class="table">
            <thead><tr><th>Tenant</th><th>Room / bed</th><th>Monthly rent</th><th>Move-in</th><th>Move-out</th><th>Actions</th></tr></thead>
            <tbody>
                @forelse ($stays as $stay)
                    <tr>
                        <td>{{ $stay->tenant->full_name }}</td><td>{{ $stay->bed->room->room_number }} / {{ $stay->bed->label }}</td>
                        <td>₱{{ number_format($stay->monthly_rate_cents / 100, 2) }} · {{ ucfirst($stay->plan) }}</td>
                        <td>{{ $stay->checked_in_at->toDateString() }}</td><td>{{ $stay->checked_out_at?->toDateString() ?? 'Active' }}</td>
                        <td>
                            @if ($stay->isActive())
                                @unless ($stay->billed_this_month)
                                    <form class="desk-inline" method="post" action="{{ route('desk.bill', $stay) }}">@csrf<button class="btn">Bill this month</button></form>
                                @endunless
                                <form class="desk-inline" method="post" action="{{ route('desk.close', $stay) }}">@csrf<button class="btn desk-secondary">Move out</button></form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6">No stays found.</td></tr>
                @endforelse
            </tbody>
        </table></div>
        {{ $stays->links() }}
    </section>
@endsection
