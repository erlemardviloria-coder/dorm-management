<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    public function index(Request $request): View
    {
        $query = Invoice::with('stay.tenant', 'stay.bed.room');
        if (! $request->user()->isStaff()) {
            $query->whereHas('stay.tenant', fn ($tenant) => $tenant->where('user_id', $request->user()->id));
        }
        if ($request->boolean('unpaid')) {
            $query->whereColumn('paid_cents', '<', 'total_cents');
        }

        return view('invoices.index', ['invoices' => $query->latest('id')->paginate(12)->withQueryString()]);
    }

    public function show(Invoice $invoice): View
    {
        Gate::authorize('view', $invoice);
        $invoice->load('stay.tenant', 'payments');

        return view('invoices.show', compact('invoice'));
    }
}
