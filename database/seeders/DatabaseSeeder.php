<?php

namespace Database\Seeders;

use App\Models\Item;
use App\Models\Ticket;
use App\Models\Unit;
use App\Models\User;
use App\Services\StockService;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // ---- Unit / Poli ----
        $units = [];
        foreach ([
            ['Poli Umum', 'PU'], ['Poli Gigi', 'PG'], ['Poli KIA & KB', 'KIA'],
            ['Ruang Tindakan / IGD', 'IGD'], ['Laboratorium', 'LAB'],
        ] as [$name, $code]) {
            $units[$code] = Unit::create(['name' => $name, 'code' => $code]);
        }

        // ---- Akun demo (password: password) ----
        $admin = User::create([
            'name' => 'Admin Manajemen', 'email' => 'admin@halmahera.test',
            'password' => 'password', 'role' => User::ROLE_MANAJEMEN,
        ]);
        $gudang = User::create([
            'name' => 'Petugas Gudang', 'email' => 'gudang@halmahera.test',
            'password' => 'password', 'role' => User::ROLE_GUDANG,
        ]);
        $poli = User::create([
            'name' => 'Staf Poli Umum', 'email' => 'poli@halmahera.test',
            'password' => 'password', 'role' => User::ROLE_POLI, 'unit_id' => $units['PU']->id,
        ]);
        User::create([
            'name' => 'Staf Poli Gigi', 'email' => 'poligigi@halmahera.test',
            'password' => 'password', 'role' => User::ROLE_POLI, 'unit_id' => $units['PG']->id,
        ]);

        // ---- Barang + batch (lewat StockService agar mutasi tercatat) ----
        $stock = app(StockService::class);

        // [kode, nama, kategori, satuan, min_stock, [[no batch, expiry|null, qty, harga satuan Rp], ...]]
        $catalog = [
            ['OBT-001', 'Paracetamol 500 mg', 'Obat', 'tablet', 200, [['PCT-2401', '+14 months', 800, 350], ['PCT-2406', '+22 months', 600, 380]]],
            ['OBT-002', 'Amoxicillin 500 mg', 'Obat', 'kapsul', 150, [['AMX-2402', '+9 months', 400, 900]]],
            ['OBT-003', 'Vitamin B Complex', 'Obat', 'tablet', 100, [['VBC-2312', '+2 months', 120, 250]]], // hampir kedaluwarsa
            ['OBT-004', 'Antasida DOEN', 'Obat', 'tablet', 100, [['ANT-2308', '-1 months', 60, 300], ['ANT-2411', '+12 months', 40, 320]]], // 1 batch kedaluwarsa (bisa dibuang)
            ['OBT-005', 'Oralit', 'Obat', 'sachet', 80, [['ORL-2405', '+18 months', 50, 1500]]], // menipis
            ['OBT-006', 'Salbutamol 2 mg', 'Obat', 'tablet', 60, []], // habis
            ['BHP-001', 'Handscoon Steril M', 'BHP', 'pasang', 50, [['HSC-2404', '+24 months', 200, 4500]]],
            ['BHP-002', 'Masker Medis 3 Ply', 'BHP', 'pcs', 100, [['MSK-2403', '+30 months', 1000, 800]]],
            ['BHP-003', 'Spuit 3 cc', 'BHP', 'pcs', 100, [['SPT-2407', '+36 months', 500, 1200]]],
            ['BHP-004', 'Kasa Steril 16x16', 'BHP', 'pak', 40, [['KSA-2405', '+20 months', 90, 7500]]],
            ['ATK-001', 'Kertas HVS A4', 'ATK', 'rim', 5, [[null, null, 20, 58000]]],
            ['ATK-002', 'Pulpen Hitam', 'ATK', 'pcs', 24, [[null, null, 60, 3500]]],
            ['ATK-003', 'Map Plastik Folder', 'ATK', 'pcs', 30, [[null, null, 100, 2500]]],
            ['KBR-001', 'Sabun Cuci Tangan 5 L', 'Kebersihan', 'jerigen', 5, [['SCT-2409', '+18 months', 12, 85000]]],
            ['KBR-002', 'Cairan Pembersih Lantai 1 L', 'Kebersihan', 'botol', 10, [['CPL-2410', '+24 months', 30, 22000]]],
            ['KBR-003', 'Kantong Sampah Medis (kuning)', 'Kebersihan', 'pak', 10, [[null, null, 40, 18000]]],
            ['KBR-004', 'Desinfektan Alkohol 70% 1 L', 'Kebersihan', 'botol', 15, [['DAL-2301', '-3 months', 8, 35000], ['DAL-2412', '+20 months', 20, 36000]]], // 1 batch kedaluwarsa
        ];

        foreach ($catalog as [$code, $name, $cat, $uom, $min, $batches]) {
            $item = Item::create(['code' => $code, 'name' => $name, 'category' => $cat, 'uom' => $uom, 'min_stock' => $min, 'stock' => 0]);
            foreach ($batches as [$batchNo, $expiry, $qty, $price]) {
                $stock->receive(
                    $item->id, $qty, $batchNo,
                    $expiry ? now()->modify($expiry)->toDateString() : null,
                    $gudang->id, 'Stok awal (seeder)', 'STOK-AWAL', (float) $price
                );
            }
        }

        // ---- Contoh tiket menunggu ----
        $demo = [
            [$poli, $units['PU'], 'Permintaan rutin mingguan', [['OBT-001', 100], ['BHP-001', 20], ['BHP-002', 50]]],
            [$poli, $units['PU'], 'Persediaan antibiotik menipis', [['OBT-002', 60], ['OBT-005', 100]]], // Oralit > stok => bisa uji "Selesai Sebagian"
        ];
        foreach ($demo as [$requester, $unit, $notes, $lines]) {
            $ticket = Ticket::create([
                'code' => Ticket::generateCode(), 'unit_id' => $unit->id, 'requester_id' => $requester->id,
                'type' => 'permintaan', 'status' => Ticket::STATUS_PENDING, 'notes' => $notes,
            ]);
            foreach ($lines as [$itemCode, $qty]) {
                $ticket->lines()->create(['item_id' => Item::where('code', $itemCode)->value('id'), 'requested_qty' => $qty]);
            }
        }
    }
}
