@can('staff')
    @if ($invoice->balanceCents() > 0)
        <form method="post" action="{{ route('invoices.collect', $invoice) }}" onsubmit="return confirm('Confirm the full outstanding balance was received in cash?')">
            @csrf
            <button class="btn" aria-label="Mark invoice #{{ $invoice->id }} paid">Mark paid</button>
        </form>
    @endif
@endcan
