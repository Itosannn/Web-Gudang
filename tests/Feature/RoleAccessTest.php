<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\Ticket;
use App\Models\Unit;
use App\Models\User;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role, ?Unit $unit = null): User
    {
        static $n = 0;
        $n++;

        return User::create([
            'name' => "U{$n}", 'email' => "u{$n}@t.test", 'password' => 'password',
            'role' => $role, 'unit_id' => $unit?->id,
        ]);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_poli_cannot_access_gudang_or_manajemen_pages(): void
    {
        $poli = $this->user('poli', Unit::create(['name' => 'Poli Umum']));

        foreach (['/tickets', '/inventory', '/inventory/create', '/opname', '/reports/monitoring', '/management/users'] as $url) {
            $this->actingAs($poli)->get($url)->assertForbidden();
        }
        $this->actingAs($poli)->get('/dashboard')->assertOk();
        $this->actingAs($poli)->get('/tickets/catalog')->assertOk();
    }

    public function test_gudang_and_manajemen_access(): void
    {
        $gudang = $this->user('gudang');
        $admin = $this->user('manajemen');

        $this->actingAs($gudang)->get('/tickets')->assertOk();
        $this->actingAs($gudang)->get('/inventory/create')->assertOk();
        $this->actingAs($gudang)->get('/management/users')->assertForbidden();
        $this->actingAs($admin)->get('/management/users')->assertOk();
        $this->actingAs($admin)->get('/inventory/create')->assertForbidden();
        $this->actingAs($admin)->get('/reports/usage')->assertOk();
    }

    public function test_poli_cannot_view_other_users_ticket(): void
    {
        $unit = Unit::create(['name' => 'Poli Umum']);
        $a = $this->user('poli', $unit);
        $b = $this->user('poli', $unit);
        $ticket = Ticket::create(['code' => 'T-1', 'unit_id' => $unit->id, 'requester_id' => $a->id]);

        $this->actingAs($b)->get("/tickets/{$ticket->id}")->assertForbidden();
        $this->actingAs($a)->get("/tickets/{$ticket->id}")->assertOk()->assertSee(route('my-tickets'));
    }

    public function test_approval_reduces_stock_atomically_and_never_goes_negative(): void
    {
        $unit = Unit::create(['name' => 'Poli Umum']);
        $poli = $this->user('poli', $unit);
        $gudang = $this->user('gudang');
        $item = Item::create(['code' => 'X', 'name' => 'Obat X', 'category' => 'Obat', 'uom' => 'tab', 'min_stock' => 1]);
        app(StockService::class)->receive($item->id, 10, 'B1', now()->addYear()->toDateString(), $gudang->id);

        $ticket = Ticket::create(['code' => 'T-2', 'unit_id' => $unit->id, 'requester_id' => $poli->id, 'status' => 'Menunggu']);
        $line = $ticket->lines()->create(['item_id' => $item->id, 'requested_qty' => 25]);

        $this->actingAs($poli)->post("/tickets/{$ticket->id}/process", ['action' => 'approve'])->assertForbidden();

        $this->actingAs($gudang)->post("/tickets/{$ticket->id}/process", [
            'action' => 'approve', 'lines' => [$line->id => ['approved' => 25]],
        ])->assertRedirect();

        $this->assertSame('Selesai Sebagian', $ticket->fresh()->status);
        $this->assertSame(0, $item->fresh()->stock);
        $this->assertSame(10, $line->fresh()->approved_qty);
        $this->assertDatabaseHas('stock_movements', ['item_id' => $item->id, 'type' => 'out', 'qty' => -10, 'ticket_id' => $ticket->id]);
    }
}
