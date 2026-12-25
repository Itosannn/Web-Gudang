<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\User;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExportAndReceiptTest extends TestCase
{
    use RefreshDatabase;

    private function gudang(): User
    {
        return User::create(['name' => 'Gudang', 'email' => 'g@t.test', 'password' => 'password', 'role' => 'gudang']);
    }

    private function seedItem(User $u): Item
    {
        $item = Item::create(['code' => 'OBT-1', 'name' => 'Paracetamol', 'category' => 'Obat', 'uom' => 'tablet', 'min_stock' => 5]);
        app(StockService::class)->receive($item->id, 20, 'B1', now()->addYear()->toDateString(), $u->id);

        return $item;
    }

    public function test_monitoring_export_formats_contain_all_items_and_timestamp(): void
    {
        $g = $this->gudang();
        $this->seedItem($g);

        $csv = $this->actingAs($g)->get('/reports/monitoring/export?format=csv');
        $csv->assertOk();
        $this->assertStringContainsString('Waktu unduh', $csv->getContent());
        $this->assertStringContainsString('Paracetamol', $csv->getContent());

        $xlsx = $this->actingAs($g)->get('/reports/monitoring/export?format=xlsx');
        $xlsx->assertOk();
        $this->assertSame('PK', substr($xlsx->getContent(), 0, 2));

        $pdf = $this->actingAs($g)->get('/reports/monitoring/export?format=pdf');
        $pdf->assertOk();
        $this->assertSame('%PDF', substr($pdf->getContent(), 0, 4));

        $this->actingAs($g)->get('/reports/monitoring/export?format=doc')->assertSessionHasErrors('format');
    }

    public function test_poli_cannot_export(): void
    {
        $poli = User::create(['name' => 'P', 'email' => 'p@t.test', 'password' => 'password', 'role' => 'poli']);
        $this->actingAs($poli)->get('/reports/monitoring/export?format=csv')->assertForbidden();
    }

    public function test_receipt_can_mix_existing_and_new_items(): void
    {
        $g = $this->gudang();
        $existing = $this->seedItem($g);

        $this->actingAs($g)->post('/inventory/receipts', [
            'reference' => 'SBBK-1',
            'lines' => [
                ['mode' => 'existing', 'item_id' => $existing->id, 'qty' => 10, 'batch_no' => 'B2', 'expiry_date' => now()->addYears(2)->toDateString()],
                ['mode' => 'new', 'name' => 'Ibuprofen 400 mg', 'category' => 'Obat', 'uom' => 'tablet', 'min_stock' => 3, 'qty' => 50],
            ],
        ])->assertRedirect('/inventory/receipts');

        $this->assertSame(30, $existing->fresh()->stock);
        $new = Item::where('name', 'Ibuprofen 400 mg')->firstOrFail();
        $this->assertSame(50, $new->stock);
        $this->assertStringStartsWith('BRG-', $new->code);
        $this->assertDatabaseHas('stock_movements', ['item_id' => $new->id, 'type' => 'in', 'qty' => 50, 'reference' => 'SBBK-1']);
    }

    public function test_receipt_rejects_duplicate_name_for_new_item_and_rolls_back(): void
    {
        $g = $this->gudang();
        $existing = $this->seedItem($g);

        $this->actingAs($g)->post('/inventory/receipts', [
            'lines' => [
                ['mode' => 'existing', 'item_id' => $existing->id, 'qty' => 5],
                ['mode' => 'new', 'name' => 'paracetamol', 'qty' => 5],
            ],
        ])->assertSessionHasErrors('lines');

        $this->assertSame(20, $existing->fresh()->stock);
    }
}
