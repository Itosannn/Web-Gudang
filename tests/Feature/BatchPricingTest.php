<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\Item;
use App\Models\StockMovement;
use App\Models\Ticket;
use App\Models\Unit;
use App\Models\User;
use App\Services\StockService;
use App\Support\Features;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BatchPricingTest extends TestCase
{
    use RefreshDatabase;

    private User $gudang;
    private Item $item;
    private Batch $cheap;   // ED lebih dekat (FEFO dulu), harga 1000
    private Batch $pricey;  // ED lebih jauh, harga 2000

    protected function setUp(): void
    {
        parent::setUp();

        $this->gudang = User::create(['name' => 'G', 'email' => 'g@t.test', 'password' => 'password', 'role' => 'gudang']);
        $this->item = Item::create(['code' => 'X-1', 'name' => 'Paracetamol', 'category' => 'Obat', 'uom' => 'tab', 'min_stock' => 1]);
        $svc = app(StockService::class);
        $this->cheap = $svc->receive($this->item->id, 10, 'CHEAP', now()->addMonths(6)->toDateString(), $this->gudang->id, null, null, 1000);
        $this->pricey = $svc->receive($this->item->id, 10, 'PRICEY', now()->addYear()->toDateString(), $this->gudang->id, null, null, 2000);
    }

    private function poli(): User
    {
        $unit = Unit::create(['name' => 'Poli Umum']);

        return User::create(['name' => 'P', 'email' => 'p@t.test', 'password' => 'password', 'role' => 'poli', 'unit_id' => $unit->id]);
    }

    public function test_edit_item_can_change_batch_price_and_is_logged(): void
    {
        $this->actingAs($this->gudang)->get("/inventory/{$this->item->id}/edit")->assertOk()->assertSee('CHEAP');

        $this->actingAs($this->gudang)->put("/inventory/{$this->item->id}", [
            'code' => 'X-1', 'name' => 'Paracetamol', 'category' => 'Obat', 'uom' => 'tab', 'min_stock' => 1,
            'batches' => [
                $this->cheap->id => ['unit_price' => 1250],
                $this->pricey->id => ['unit_price' => 2000], // tidak berubah
            ],
        ])->assertRedirect();

        $this->assertEqualsWithDelta(1250.0, $this->cheap->fresh()->unit_price, 0.001);
        $this->assertSame(1, StockMovement::where('type', 'reprice')->count());
        $log = StockMovement::where('type', 'reprice')->first();
        $this->assertSame(0, $log->qty);
        $this->assertSame($this->cheap->id, $log->batch_id);
        $this->assertSame(20, $this->item->fresh()->stock); // stok tidak berubah
    }

    public function test_edit_ignores_batch_of_other_item(): void
    {
        $other = Item::create(['code' => 'Y-1', 'name' => 'Lain', 'category' => 'Obat', 'uom' => 'pcs', 'min_stock' => 0]);
        $b = app(StockService::class)->receive($other->id, 5, 'O1', null, $this->gudang->id, null, null, 500);

        $this->actingAs($this->gudang)->put("/inventory/{$this->item->id}", [
            'code' => 'X-1', 'name' => 'Paracetamol', 'category' => 'Obat', 'uom' => 'tab', 'min_stock' => 1,
            'batches' => [$b->id => ['unit_price' => 99999]],
        ])->assertRedirect();

        $this->assertEqualsWithDelta(500.0, $b->fresh()->unit_price, 0.001);
    }

    public function test_walkin_can_choose_specific_batch_and_price(): void
    {
        $unit = Unit::create(['name' => 'Poli Gigi']);

        // pilih batch PRICEY (bukan FEFO)
        $this->actingAs($this->gudang)->post('/tickets/walkin', [
            'unit_id' => $unit->id,
            'lines' => [['item_id' => $this->item->id, 'batch_id' => $this->pricey->id, 'qty' => 3]],
        ])->assertRedirect();

        $this->assertSame(10, $this->cheap->fresh()->qty);
        $this->assertSame(7, $this->pricey->fresh()->qty);
        $m = StockMovement::where('type', 'out')->firstOrFail();
        $this->assertSame($this->pricey->id, $m->batch_id);
        $this->assertEqualsWithDelta(2000.0, $m->unit_price, 0.001);
        $this->assertEqualsWithDelta(-6000.0, $m->value(), 0.001);

        $ticket = Ticket::firstOrFail();
        $this->assertSame($this->pricey->id, $ticket->lines()->first()->batch_id);
        $this->actingAs($this->gudang)->get("/tickets/{$ticket->id}")->assertOk()->assertSee('PRICEY');
    }

    public function test_walkin_mixed_specific_and_auto_lines_and_limits(): void
    {
        $unit = Unit::create(['name' => 'Poli Gigi']);

        // 8 dari PRICEY + 12 otomatis (hanya 10 + 2 sisa FEFO tersedia = 12 -> OK karena CHEAP 10 + PRICEY sisa 2)
        $this->actingAs($this->gudang)->post('/tickets/walkin', [
            'unit_id' => $unit->id,
            'lines' => [
                ['item_id' => $this->item->id, 'batch_id' => $this->pricey->id, 'qty' => 8],
                ['item_id' => $this->item->id, 'batch_id' => '', 'qty' => 12],
            ],
        ])->assertRedirect();
        $this->assertSame(0, $this->cheap->fresh()->qty);
        $this->assertSame(0, $this->pricey->fresh()->qty);
        $this->assertSame(0, $this->item->fresh()->stock);
    }

    public function test_walkin_rejects_over_batch_expired_and_mismatched_batch(): void
    {
        $unit = Unit::create(['name' => 'Poli Gigi']);
        $other = Item::create(['code' => 'Y-2', 'name' => 'Lain', 'category' => 'Obat', 'uom' => 'pcs', 'min_stock' => 0]);
        $foreign = app(StockService::class)->receive($other->id, 5, 'F1', null, $this->gudang->id, null, null, 100);
        $expired = app(StockService::class)->receive($this->item->id, 4, 'OLD', now()->subDay()->toDateString(), $this->gudang->id, null, null, 10);

        foreach ([
            ['batch_id' => $this->cheap->id, 'qty' => 11],     // melebihi sisa batch
            ['batch_id' => $foreign->id, 'qty' => 1],          // bukan batch barang ini
            ['batch_id' => $expired->id, 'qty' => 1],          // kedaluwarsa
        ] as $line) {
            $this->actingAs($this->gudang)->post('/tickets/walkin', [
                'unit_id' => $unit->id,
                'lines' => [['item_id' => $this->item->id] + $line],
            ])->assertSessionHasErrors('lines');
        }
        $this->assertSame(10, $this->cheap->fresh()->qty);
        $this->assertSame(0, Ticket::count());
    }

    public function test_poli_batch_visibility_follows_feature_flag(): void
    {
        $poli = $this->poli();
        $resp = $this->actingAs($poli)->get('/tickets/create');
        $resp->assertOk();

        if (Features::POLI_PICK_BATCH) {
            $resp->assertSee('PRICEY');
            $resp->assertSee('Rp 2.000');
            $this->actingAs($poli)->get('/tickets/catalog')->assertOk()->assertSee('Rp 1.000');
        } else {
            $resp->assertDontSee('PRICEY');
            $resp->assertDontSee('Rp 2.000');
            $this->actingAs($poli)->get('/tickets/catalog')->assertOk()->assertDontSee('Rp 1.000');
        }
    }

    public function test_poli_request_with_batch_is_honored_only_in_version_2(): void
    {
        $poli = $this->poli();

        $this->actingAs($poli)->post('/tickets', [
            'lines' => [['item_id' => $this->item->id, 'batch_id' => $this->pricey->id, 'qty' => 4]],
        ])->assertRedirect();

        $ticket = Ticket::firstOrFail();
        $line = $ticket->lines()->firstOrFail();

        $this->actingAs($this->gudang)->post("/tickets/{$ticket->id}/process", [
            'action' => 'approve', 'lines' => [$line->id => ['approved' => 4]],
        ])->assertRedirect();

        if (Features::POLI_PICK_BATCH) {
            $this->assertSame($this->pricey->id, $line->batch_id);
            $this->assertSame(6, $this->pricey->fresh()->qty);
            $this->assertSame(10, $this->cheap->fresh()->qty);
        } else {
            $this->assertNull($line->batch_id);          // batch dari poli diabaikan
            $this->assertSame(6, $this->cheap->fresh()->qty); // FEFO: CHEAP lebih dulu
            $this->assertSame(10, $this->pricey->fresh()->qty);
        }
    }
}
