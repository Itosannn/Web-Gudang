<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\Item;
use App\Models\StockMovement;
use App\Models\Ticket;
use App\Models\Unit;
use App\Models\User;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinanceDisposalTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        return User::create(['name' => ucfirst($role), 'email' => "{$role}@t.test", 'password' => 'password', 'role' => $role]);
    }

    private function item(string $code, string $name, string $cat): Item
    {
        return Item::create(['code' => $code, 'name' => $name, 'category' => $cat, 'uom' => 'pcs', 'min_stock' => 1]);
    }

    public function test_receipt_records_price_and_weighted_average(): void
    {
        $g = $this->user('gudang');
        $item = $this->item('A-1', 'Pulpen', 'ATK');
        $exp = now()->addYear()->toDateString();

        $this->actingAs($g)->post('/inventory/receipts', ['lines' => [
            ['mode' => 'existing', 'item_id' => $item->id, 'qty' => 10, 'unit_price' => 1000, 'batch_no' => 'B1', 'expiry_date' => $exp],
        ]])->assertRedirect();
        $this->actingAs($g)->post('/inventory/receipts', ['lines' => [
            ['mode' => 'existing', 'item_id' => $item->id, 'qty' => 10, 'unit_price' => 2000, 'batch_no' => 'B1', 'expiry_date' => $exp],
        ]])->assertRedirect();

        $batch = Batch::where('item_id', $item->id)->firstOrFail();
        $this->assertSame(20, $batch->qty);
        $this->assertEqualsWithDelta(1500.0, $batch->unit_price, 0.001);
        $this->assertDatabaseHas('stock_movements', ['item_id' => $item->id, 'type' => 'in', 'unit_price' => 2000]);
    }

    public function test_issue_uses_batch_price_in_movement(): void
    {
        $g = $this->user('gudang');
        $item = $this->item('A-2', 'Kertas', 'ATK');
        $svc = app(StockService::class);
        $svc->receive($item->id, 10, 'B1', now()->addYear()->toDateString(), $g->id, null, null, 50000);

        $this->assertSame(4, $svc->issue($item->id, 4, $g->id, null, 'T'));
        $m = StockMovement::where('type', 'out')->firstOrFail();
        $this->assertSame(-4, $m->qty);
        $this->assertEqualsWithDelta(-200000.0, $m->value(), 0.001);
    }

    public function test_expired_batch_can_be_disposed_and_is_recorded(): void
    {
        $g = $this->user('gudang');
        $item = $this->item('K-1', 'Desinfektan', 'Kebersihan');
        $svc = app(StockService::class);
        $expired = $svc->receive($item->id, 8, 'OLD', now()->subMonth()->toDateString(), $g->id, null, null, 35000);
        $good = $svc->receive($item->id, 5, 'NEW', now()->addYear()->toDateString(), $g->id, null, null, 36000);

        $this->actingAs($g)->get('/inventory/expired')->assertOk()->assertSee('OLD');

        // batch yang belum kedaluwarsa tidak boleh dibuang
        $this->actingAs($g)->post("/inventory/batches/{$good->id}/dispose")->assertSessionHasErrors('batch');
        $this->assertSame(13, $item->fresh()->stock);

        $this->actingAs($g)->post("/inventory/batches/{$expired->id}/dispose")->assertSessionHas('success');

        $this->assertSame(5, $item->fresh()->stock);
        $this->assertSame(0, $expired->fresh()->qty);
        $this->assertDatabaseHas('stock_movements', [
            'item_id' => $item->id, 'batch_id' => $expired->id, 'type' => 'dispose', 'qty' => -8, 'unit_price' => 35000,
        ]);

        // dibuang kedua kali ditolak
        $this->actingAs($g)->post("/inventory/batches/{$expired->id}/dispose")->assertSessionHasErrors('batch');
    }

    public function test_only_gudang_can_dispose(): void
    {
        $g = $this->user('gudang');
        $admin = $this->user('manajemen');
        $poli = $this->user('poli');
        $item = $this->item('K-2', 'Sabun', 'Kebersihan');
        $b = app(StockService::class)->receive($item->id, 3, 'OLD', now()->subDay()->toDateString(), $g->id);

        $this->actingAs($admin)->post("/inventory/batches/{$b->id}/dispose")->assertForbidden();
        $this->actingAs($poli)->post("/inventory/batches/{$b->id}/dispose")->assertForbidden();
        $this->actingAs($admin)->get('/inventory/expired')->assertOk();
        $this->actingAs($poli)->get('/inventory/expired')->assertForbidden();
    }

    public function test_finance_and_exports_can_be_filtered_by_category(): void
    {
        $g = $this->user('gudang');
        $svc = app(StockService::class);
        $atk = $this->item('A-3', 'Pulpen Hitam', 'ATK');
        $kbr = $this->item('K-3', 'Pel Lantai', 'Kebersihan');
        $svc->receive($atk->id, 10, null, null, $g->id, null, null, 3500);
        $svc->receive($kbr->id, 4, null, null, $g->id, null, null, 22000);

        $this->actingAs($g)->get('/reports/finance')->assertOk();

        $csv = $this->actingAs($g)->get('/reports/finance/export?format=csv&category=ATK')->getContent();
        $this->assertStringContainsString('Pulpen Hitam', $csv);
        $this->assertStringNotContainsString('Pel Lantai', $csv);
        $this->assertStringContainsString('35000', $csv); // nilai persediaan 10 x 3500

        $mon = $this->actingAs($g)->get('/reports/monitoring/export?format=csv&category=Kebersihan')->getContent();
        $this->assertStringContainsString('Pel Lantai', $mon);
        $this->assertStringNotContainsString('Pulpen Hitam', $mon);
        $this->assertStringContainsString('88000', $mon); // 4 x 22000

        foreach (['pdf' => '%PDF', 'xlsx' => 'PK'] as $fmt => $magic) {
            $r = $this->actingAs($g)->get("/reports/finance/export?format={$fmt}&category=ATK");
            $r->assertOk();
            $this->assertStringStartsWith($magic, $r->getContent());
        }

        $mv = $this->actingAs($g)->get('/reports/movements/export?format=csv&category=ATK&type=in')->getContent();
        $this->assertStringContainsString('Pulpen Hitam', $mv);
        $this->assertStringNotContainsString('Pel Lantai', $mv);
    }

    public function test_usage_report_shows_value(): void
    {
        $g = $this->user('gudang');
        $unit = Unit::create(['name' => 'Poli Umum']);
        $item = $this->item('A-4', 'Map', 'ATK');
        app(StockService::class)->receive($item->id, 10, null, null, $g->id, null, null, 2500);
        $t = Ticket::create(['code' => 'T-9', 'unit_id' => $unit->id, 'requester_id' => $g->id]);
        app(StockService::class)->issue($item->id, 4, $g->id, $t->id, 'T-9');

        $this->actingAs($g)->get('/reports/usage')->assertOk()->assertSee('10.000');
    }
}
