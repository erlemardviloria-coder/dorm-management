<?php

namespace Tests\Feature;

use App\Models\Building;
use App\Models\Invoice;
use App\Models\Room;
use App\Models\Stay;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FrontDeskTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_can_manage_a_complete_stay(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 26));
        $manager = User::create(['email' => 'manager@example.test', 'password' => 'secret', 'role' => 'staff', 'active' => true]);
        $this->actingAs($manager);
        $this->post(route('records.save', 'buildings'), ['name' => 'North Hall'])->assertSessionHasNoErrors();
        $this->post(route('records.save', 'rooms'), [
            'room_number' => '101', 'building_id' => Building::sole()->id, 'capacity' => 1, 'rent' => 1005,
        ])->assertSessionHasNoErrors();
        $this->post(route('records.save', 'tenants'), [
            'full_name' => 'Test Resident', 'email' => 'resident@example.test',
        ])->assertSessionHasNoErrors();

        $room = Room::sole();
        $tenant = Tenant::sole();
        $this->get(route('records.index', ['type' => 'rooms', 'edit' => $room->id]))->assertOk()->assertSee('North Hall');
        $this->get(route('desk.index'))->assertOk()->assertSee('Test Resident');
        $admission = ['tenant_id' => $tenant->id, 'room_id' => $room->id, 'plan' => 'scholar'];
        $this->post(route('desk.admit'), $admission)->assertSessionHasNoErrors();
        $this->post(route('desk.admit'), $admission)->assertSessionHasErrors('room_id');

        $stay = Stay::sole();
        $invoice = Invoice::sole();
        $this->assertSame(90500, $invoice->total_cents);
        $this->post(route('desk.bill', $stay))->assertSessionHasErrors('month');
        $this->post(route('desk.close', $stay))->assertSessionHasErrors('stay');
        $this->get(route('invoices.index'))->assertOk()->assertSee('Mark invoice #'.$invoice->id.' paid');
        $this->get(route('invoices.show', $invoice))->assertOk()->assertSee('Mark paid');
        $this->from(route('invoices.index'))->post(route('invoices.collect', $invoice))
            ->assertRedirect(route('invoices.index'))->assertSessionHasNoErrors();
        $this->get(route('invoices.index'))->assertOk()->assertSee('Paid')->assertDontSee('Mark invoice #'.$invoice->id.' paid');
        $this->assertDatabaseHas('payments', ['invoice_id' => $invoice->id, 'amount_cents' => 90500]);
        $this->post(route('invoices.collect', $invoice))->assertSessionHasErrors('invoice');

        $this->travelTo(now()->addMonth());
        $this->post(route('desk.bill', $stay))->assertSessionHasNoErrors();
        $this->post(route('invoices.collect', Invoice::latest('id')->firstOrFail()))->assertSessionHasNoErrors();
        $this->post(route('desk.close', $stay))->assertSessionHasNoErrors();
        $this->assertFalse($stay->fresh()->isActive());
        $this->assertTrue($room->beds()->sole()->isAvailable(now()));
        $this->get(route('reports.index'))->assertOk()->assertSee('905.00');
        $this->get(route('desk.audit'))->assertOk()->assertSee('Tenant moved out');
    }

    public function test_only_managers_can_sign_in(): void
    {
        $manager = User::create(['email' => 'manager@example.test', 'password' => 'secret', 'role' => 'staff', 'active' => true]);
        $this->post(route('login'), ['email' => $manager->email, 'password' => 'secret'])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($manager);
        $this->get(route('desk.index'))->assertOk();
        $this->post(route('logout'))->assertRedirect(route('login'));

        $clerk = User::create(['email' => 'clerk@example.test', 'password' => 'secret', 'role' => 'staff', 'active' => true]);
        $clerk->forceFill(['is_clerk' => true])->save();
        $this->from(route('login'))->post(route('login'), ['email' => $clerk->email, 'password' => 'secret'])
            ->assertRedirect(route('login'))->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->actingAs($clerk)->get(route('desk.index'))->assertRedirect(route('login'));
        $this->assertGuest();

        $tenant = User::create(['email' => 'tenant@example.test', 'password' => 'secret', 'role' => 'tenant', 'active' => true]);
        $this->from(route('login'))->post(route('login'), ['email' => $tenant->email, 'password' => 'secret'])
            ->assertRedirect(route('login'))->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->actingAs($tenant)->get(route('invoices.index'))->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
