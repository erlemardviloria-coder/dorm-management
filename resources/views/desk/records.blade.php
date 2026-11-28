@extends('layouts.master', ['title' => ucfirst($type)])

@section('content')
    <h1>{{ ucfirst($type) }}</h1>
    @can('manage')
        <section class="card desk-section">
            <h2>{{ $edit ? 'Edit record' : 'Add record' }}</h2>
            <form class="desk-form" method="post" action="{{ route('records.save', ['type' => $type, 'id' => $edit?->id]) }}">
                @csrf
                <label>{{ $type === 'rooms' ? 'Room number' : 'Name' }}
                    <input class="input" name="{{ $field }}" value="{{ old($field, $edit?->{$field}) }}" maxlength="100" required>
                </label>
                @if ($type === 'rooms')
                    <label>Building
                        <select class="input" name="building_id" required>
                            <option value="">Select a building</option>
                            @foreach ($buildings as $id => $name)
                                <option value="{{ $id }}" @selected(old('building_id', $edit?->building_id) == $id)>{{ $name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>Bed capacity <input class="input" type="number" name="capacity" min="1" max="100" required value="{{ old('capacity', $edit?->beds()->where('enabled', true)->count() ?? 1) }}"></label>
                    <label>Monthly rent (₱) <input class="input" type="number" name="rent" min="1" max="1000000" required value="{{ old('rent', $edit ? $edit->monthly_rate_cents / 100 : '') }}"></label>
                @elseif ($type === 'tenants')
                    <label>Email <input class="input" type="email" name="email" required value="{{ old('email', $edit?->email) }}"></label>
                    <label>Phone <input class="input" type="tel" name="phone" value="{{ old('phone', $edit?->phone) }}"></label>
                @endif
                <button class="btn">Save record</button>
                @if ($edit)<a class="link" href="{{ route('records.index', $type) }}">Cancel edit</a>@endif
            </form>
        </section>
    @endcan
    <section class="card desk-section">
        <form class="desk-form" method="get">
            <label>Search {{ $type }} <input class="input" name="q" value="{{ request('q') }}"></label>
            <button class="btn">Search</button>
        </form>
        <div class="table-wrap"><table class="table">
            <thead><tr><th>{{ $type === 'rooms' ? 'Room' : 'Name' }}</th>
                @if ($type === 'rooms')<th>Building</th><th>Beds</th><th>Monthly rent</th>@endif
                @if ($type === 'tenants')<th>Email</th><th>Phone</th>@endif
                @can('manage')<th>Actions</th>@endcan
            </tr></thead>
            <tbody>
                @forelse ($rows as $row)
                    <tr><td>{{ $row->{$field} }}</td>
                        @if ($type === 'rooms')<td>{{ $buildings[$row->building_id] ?? 'Unassigned' }}</td><td>{{ $row->capacity }}</td><td>₱{{ number_format($row->monthly_rate_cents / 100, 2) }}</td>@endif
                        @if ($type === 'tenants')<td>{{ $row->email ?? '—' }}</td><td>{{ $row->phone ?: '—' }}</td>@endif
                        @can('manage')
                            <td>
                                <a class="link" href="{{ route('records.index', ['type' => $type, 'edit' => $row->id]) }}">Edit</a>
                                <form class="desk-inline" method="post" action="{{ route('records.remove', [$type, $row->id]) }}" onsubmit="return confirm('Delete this record?')">
                                    @csrf @method('DELETE')
                                    <button class="btn desk-secondary">Delete</button>
                                </form>
                            </td>
                        @endcan
                    </tr>
                @empty
                    <tr><td colspan="5">No {{ $type }} found.</td></tr>
                @endforelse
            </tbody>
        </table></div>
        {{ $rows->links() }}
    </section>
@endsection
