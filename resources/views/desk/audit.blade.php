@extends('layouts.master', ['title' => 'Audit log'])

@section('content')
    <h1>Audit log</h1>
    <div class="card table-wrap desk-section"><table class="table">
        <thead><tr><th>Time</th><th>Staff account</th><th>Action</th><th>Record</th></tr></thead>
        <tbody>@forelse ($events as $event)
            <tr><td>{{ $event->occurred_at }}</td><td>{{ $event->email ?? '—' }}</td><td>{{ ucfirst(str_replace('_', ' ', $event->action)) }}</td><td>{{ $event->subject_type }} #{{ $event->subject_id }}</td></tr>
        @empty<tr><td colspan="4">No events recorded.</td></tr>@endforelse</tbody>
    </table></div>
    {{ $events->links() }}
@endsection
