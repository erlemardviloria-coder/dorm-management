<?php

namespace App\Http\Controllers;

use App\Domain\Payments\CashPaymentMethod;
use App\DTO\PaymentRequest;
use App\Models\AuditEntry;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Room;
use App\Models\Stay;
use App\Models\Tenant;
use App\Services\BillingService;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DeskController extends Controller
{
    public function __construct(private BillingService $billing) {}

    public function index(Request $request)
    {
        $term = $request->string('q')->trim()->toString();
        $stays = Stay::with('tenant', 'bed.room')
            ->withExists(['invoices as billed_this_month' => fn ($query) => $query->where('billing_month', now()->format('Y-m'))])
            ->when($term !== '', fn ($query) => $query->where(fn ($match) => $match
                ->whereHas('tenant', fn ($tenant) => $tenant->where('full_name', 'like', '%'.$term.'%'))
                ->orWhereHas('bed.room', fn ($room) => $room->where('room_number', 'like', '%'.$term.'%'))))
            ->latest('id')->paginate(12)->withQueryString();
        $tenants = Tenant::whereDoesntHave('stays', fn ($query) => $query->whereNull('checked_out_at'))->orderBy('full_name')->get();
        $available = fn ($query) => $query->where('enabled', true)
            ->whereDoesntHave('stays', fn ($stays) => $stays->whereNull('checked_out_at'));
        $rooms = Room::whereHas('beds', $available)->withCount(['beds as available' => $available])
            ->orderBy('room_number')->get();

        return view('desk.index', compact('stays', 'tenants', 'rooms'));
    }

    public function admit(Request $request)
    {
        $data = $request->validate([
            'tenant_id' => 'required|exists:tenants,id',
            'room_id' => 'required|exists:rooms,id',
            'plan' => 'required|in:standard,scholar',
        ]);
        DB::transaction(function () use ($data) {
            $tenant = Tenant::lockForUpdate()->findOrFail($data['tenant_id']);
            $room = Room::lockForUpdate()->findOrFail($data['room_id']);
            $bed = $room->beds()->where('enabled', true)
                ->whereDoesntHave('stays', fn ($query) => $query->whereNull('checked_out_at'))->oldest('id')->first();
            if (! $bed) {
                throw ValidationException::withMessages(['room_id' => 'There are no available beds in this room.']);
            }
            try {
                $stay = $tenant->checkIn($bed, now());
            } catch (DomainException $error) {
                throw ValidationException::withMessages(['tenant_id' => $error->getMessage()]);
            }
            $rate = $data['plan'] === 'scholar'
                ? intdiv($room->monthly_rate_cents * 9 + 500, 1000) * 100
                : $room->monthly_rate_cents;
            $stay->forceFill(['plan' => $data['plan'], 'monthly_rate_cents' => $rate])->save();
            $this->billing->issueMonthlyInvoice($stay, now()->format('Y-m'));
            $this->auditStay('tenant_moved_in', $stay);
        }, 3);

        return back()->with('status', 'Tenant moved in and first rent bill issued.');
    }

    public function bill(Stay $stay)
    {
        DB::transaction(function () use ($stay) {
            $locked = $this->activeStay($stay);
            $this->billing->issueMonthlyInvoice($locked, now()->format('Y-m'));
        }, 3);

        return back()->with('status', 'Monthly rent bill issued.');
    }

    public function close(Stay $stay)
    {
        DB::transaction(function () use ($stay) {
            $locked = $this->activeStay($stay);
            if ($locked->invoices()->whereColumn('paid_cents', '<', 'total_cents')->exists()) {
                throw ValidationException::withMessages(['stay' => 'Collect outstanding rent before move-out.']);
            }
            $locked->checkOut(now());
            $this->auditStay('tenant_moved_out', $locked);
        }, 3);

        return back()->with('status', 'Tenant moved out. The bed is available again.');
    }

    public function collect(Invoice $invoice)
    {
        DB::transaction(function () use ($invoice) {
            Stay::lockForUpdate()->findOrFail($invoice->stay_id);
            $locked = Invoice::lockForUpdate()->findOrFail($invoice->id);
            if ($locked->balanceCents() <= 0) {
                throw ValidationException::withMessages(['invoice' => 'This invoice is already settled.']);
            }
            $this->billing->recordPayment($locked, new CashPaymentMethod, new PaymentRequest($locked->balanceCents(), 'cash', staffVerified: true));
        }, 3);

        return back()->with('status', 'Full cash payment recorded.');
    }

    public function reports(Request $request)
    {
        $request->merge([
            'from' => $request->input('from', today()->startOfMonth()->toDateString()),
            'to' => $request->input('to', today()->toDateString()),
        ]);
        ['from' => $from, 'to' => $to] = $request->validate([
            'from' => 'required|date_format:Y-m-d',
            'to' => 'required|date_format:Y-m-d|after_or_equal:from',
        ]);
        $range = [$from.' 00:00:00', $to.' 23:59:59'];
        $collections = Payment::whereBetween('paid_at', $range)
            ->selectRaw('DATE(paid_at) as day, COUNT(*) as payment_count, SUM(amount_cents) as total')
            ->groupByRaw('DATE(paid_at)')->orderBy('day')->get();
        $admissions = Stay::join('beds', 'beds.id', '=', 'stays.bed_id')->join('rooms', 'rooms.id', '=', 'beds.room_id')
            ->whereBetween('checked_in_at', $range)->selectRaw('rooms.room_number, COUNT(*) as arrivals')
            ->groupBy('rooms.room_number')->orderBy('rooms.room_number')->get();

        return view('desk.reports', compact('from', 'to', 'collections', 'admissions'));
    }

    public function audit()
    {
        $events = AuditEntry::leftJoin('users', 'users.id', '=', 'audit_entries.user_id')
            ->select('audit_entries.*', 'users.email')->latest('audit_entries.id')->paginate(20);

        return view('desk.audit', compact('events'));
    }

    private function activeStay(Stay $stay): Stay
    {
        $locked = Stay::lockForUpdate()->findOrFail($stay->id);
        if (! $locked->isActive()) {
            throw ValidationException::withMessages(['stay' => 'This stay has already ended.']);
        }

        return $locked;
    }

    private function auditStay(string $action, Stay $stay): void
    {
        AuditEntry::create(['user_id' => auth()->id(), 'action' => $action, 'subject_type' => 'Stay', 'subject_id' => $stay->id, 'occurred_at' => now()]);
    }
}
