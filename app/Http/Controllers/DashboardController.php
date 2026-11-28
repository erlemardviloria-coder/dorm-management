<?php

namespace App\Http\Controllers;

use App\Models\Bed;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Stay;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View|RedirectResponse
    {
        if (! auth()->user()->isStaff()) {
            return to_route('invoices.index');
        }

        $beds = Bed::where('enabled', true)->count();
        $occupied = Stay::whereNull('checked_out_at')->count();

        return view('dashboard', [
            'beds' => $beds,
            'occupied' => $occupied,
            'occupancyPercent' => $beds ? (int) round(($occupied / $beds) * 100) : 0,
            'collections' => Payment::whereBetween('paid_at', [now()->startOfMonth(), now()->endOfMonth()])->sum('amount_cents'),
            'unpaid' => Invoice::query()->selectRaw('COALESCE(SUM(total_cents - paid_cents), 0) AS balance')->value('balance'),
        ]);
    }
}
