<?php

namespace App\Services;

use App\Models\Batch;
use App\Models\Item;
use App\Models\StockMovement;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

/**
 * Seluruh perubahan stok HARUS lewat service ini agar items.stock,
 * batches.qty dan stock_movements selalu sinkron (atomik, tanpa stok minus).
 * Setiap mutasi mencatat harga satuan batch sehingga nilai (Rp) bisa dilaporkan.
 */
class StockService
{
    /** Stok yang boleh dikeluarkan (batch kedaluwarsa tidak dihitung). */
    public function available(int $itemId): int
    {
        return (int) Batch::where('item_id', $itemId)
            ->where(fn ($q) => $q->whereNull('expiry_date')->orWhere('expiry_date', '>=', today()->toDateString()))
            ->sum('qty');
    }

    /**
     * Penerimaan barang -> tambah batch + stok + mutasi "in".
     * Bila batch (no. batch + ED) sudah ada, harga dirata-rata berbobot.
     */
    public function receive(
        int $itemId,
        int $qty,
        ?string $batchNo,
        ?string $expiry,
        int $userId,
        ?string $notes = null,
        ?string $reference = null,
        float $unitPrice = 0.0
    ): Batch {
        return DB::transaction(function () use ($itemId, $qty, $batchNo, $expiry, $userId, $notes, $reference, $unitPrice) {
            $item = Item::lockForUpdate()->findOrFail($itemId);

            $batchNo = $batchNo ?: 'B'.now()->format('ymd').'-'.str_pad((string) ($item->batches()->count() + 1), 2, '0', STR_PAD_LEFT);

            $batch = Batch::firstOrNew([
                'item_id' => $item->id,
                'batch_no' => $batchNo,
                'expiry_date' => $expiry ?: null,
            ]);

            $oldQty = (int) $batch->qty;
            $oldPrice = (float) $batch->unit_price;
            $newQty = $oldQty + $qty;

            $batch->received_at = $batch->received_at ?? today();
            $batch->qty = $newQty;
            $batch->unit_price = round((($oldQty * $oldPrice) + ($qty * $unitPrice)) / $newQty, 2);
            $batch->save();

            $item->stock = $item->stock + $qty;
            $item->save();

            StockMovement::create([
                'item_id' => $item->id,
                'batch_id' => $batch->id,
                'user_id' => $userId,
                'type' => StockMovement::TYPE_IN,
                'qty' => $qty,
                'balance_after' => $item->stock,
                'unit_price' => $unitPrice,
                'reference' => $reference,
                'notes' => $notes,
            ]);

            return $batch;
        });
    }

    /**
     * Pengeluaran barang metode FEFO (batch paling cepat kedaluwarsa dulu).
     * Mengembalikan jumlah yang BENAR-BENAR dikeluarkan (<= $qty, tidak pernah membuat stok minus).
     * Harga mutasi = harga batch yang dikeluarkan.
     */
    public function issue(int $itemId, int $qty, int $userId, ?int $ticketId = null, ?string $reference = null, ?string $notes = null): int
    {
        if ($qty <= 0) {
            return 0;
        }

        return DB::transaction(function () use ($itemId, $qty, $userId, $ticketId, $reference, $notes) {
            $item = Item::lockForUpdate()->findOrFail($itemId);

            $batches = Batch::where('item_id', $item->id)
                ->where('qty', '>', 0)
                ->where(fn ($q) => $q->whereNull('expiry_date')->orWhere('expiry_date', '>=', today()->toDateString()))
                ->orderByRaw('expiry_date is null')
                ->orderBy('expiry_date')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $remaining = $qty;
            $issued = 0;

            foreach ($batches as $batch) {
                if ($remaining <= 0) {
                    break;
                }

                $take = min($remaining, $batch->qty, $item->stock);
                if ($take <= 0) {
                    continue;
                }

                $batch->qty -= $take;
                $batch->save();

                $item->stock -= $take;
                $item->save();

                StockMovement::create([
                    'item_id' => $item->id,
                    'batch_id' => $batch->id,
                    'ticket_id' => $ticketId,
                    'user_id' => $userId,
                    'type' => StockMovement::TYPE_OUT,
                    'qty' => -$take,
                    'balance_after' => $item->stock,
                    'unit_price' => (float) $batch->unit_price,
                    'reference' => $reference,
                    'notes' => $notes,
                ]);

                $remaining -= $take;
                $issued += $take;
            }

            return $issued;
        });
    }


    /**
     * Pengeluaran dari BATCH TERTENTU (bukan FEFO). Harga mutasi = harga batch tersebut.
     * Mengembalikan jumlah yang benar-benar dikeluarkan (0 bila batch kedaluwarsa/kosong).
     */
    public function issueFromBatch(int $batchId, int $qty, int $userId, ?int $ticketId = null, ?string $reference = null, ?string $notes = null): int
    {
        if ($qty <= 0) {
            return 0;
        }

        return DB::transaction(function () use ($batchId, $qty, $userId, $ticketId, $reference, $notes) {
            $itemId = Batch::whereKey($batchId)->value('item_id');
            if (! $itemId) {
                return 0;
            }

            $item = Item::lockForUpdate()->findOrFail($itemId);
            $batch = Batch::lockForUpdate()->findOrFail($batchId);

            if ($batch->isExpired()) {
                return 0;
            }

            $take = min($qty, $batch->qty, $item->stock);
            if ($take <= 0) {
                return 0;
            }

            $batch->qty -= $take;
            $batch->save();

            $item->stock -= $take;
            $item->save();

            StockMovement::create([
                'item_id' => $item->id,
                'batch_id' => $batch->id,
                'ticket_id' => $ticketId,
                'user_id' => $userId,
                'type' => StockMovement::TYPE_OUT,
                'qty' => -$take,
                'balance_after' => $item->stock,
                'unit_price' => (float) $batch->unit_price,
                'reference' => $reference,
                'notes' => $notes,
            ]);

            return $take;
        });
    }

    /**
     * Ubah harga satuan sebuah batch (koreksi harga). Mengembalikan true bila harga berubah.
     * Dicatat di kartu stok sebagai mutasi "Ubah Harga" (qty 0) sebagai jejak audit.
     * Riwayat mutasi sebelumnya TIDAK diubah; nilai persediaan & pengeluaran berikutnya memakai harga baru.
     */
    public function updateBatchPrice(int $batchId, int $itemId, float $newPrice, int $userId): bool
    {
        return DB::transaction(function () use ($batchId, $itemId, $newPrice, $userId) {
            $item = Item::lockForUpdate()->findOrFail($itemId);
            $batch = Batch::lockForUpdate()->where('item_id', $item->id)->find($batchId);

            if (! $batch) {
                return false;
            }

            $old = (float) $batch->unit_price;
            $newPrice = round($newPrice, 2);
            if (abs($newPrice - $old) < 0.005) {
                return false;
            }

            $batch->unit_price = $newPrice;
            $batch->save();

            StockMovement::create([
                'item_id' => $item->id,
                'batch_id' => $batch->id,
                'user_id' => $userId,
                'type' => StockMovement::TYPE_REPRICE,
                'qty' => 0,
                'balance_after' => $item->stock,
                'unit_price' => $newPrice,
                'reference' => 'UBAH-HARGA',
                'notes' => 'Harga batch '.$batch->batch_no.' diubah dari Rp '.Money::num($old).' ke Rp '.Money::num($newPrice),
            ]);

            return true;
        });
    }

    /** Koreksi stok hasil opname untuk satu batch. Mengembalikan selisih (fisik - sistem). */
    public function adjustBatch(int $batchId, int $physical, int $userId, ?string $notes = null, ?string $reference = null): int
    {
        return DB::transaction(function () use ($batchId, $physical, $userId, $notes, $reference) {
            // urutan lock sama dengan issue(): item dulu, baru batch
            $itemId = Batch::whereKey($batchId)->value('item_id');
            $item = Item::lockForUpdate()->findOrFail($itemId);
            $batch = Batch::lockForUpdate()->findOrFail($batchId);

            $diff = $physical - $batch->qty;
            if ($diff === 0) {
                return 0;
            }

            $batch->qty = $physical;
            $batch->save();

            $item->stock = max(0, $item->stock + $diff);
            $item->save();

            StockMovement::create([
                'item_id' => $item->id,
                'batch_id' => $batch->id,
                'user_id' => $userId,
                'type' => StockMovement::TYPE_ADJUST,
                'qty' => $diff,
                'balance_after' => $item->stock,
                'unit_price' => (float) $batch->unit_price,
                'reference' => $reference,
                'notes' => $notes,
            ]);

            return $diff;
        });
    }

    /**
     * Membuang SELURUH sisa stok sebuah batch yang sudah kedaluwarsa.
     * Stok & nilai persediaan berkurang, tercatat sebagai mutasi "dispose" (Dibuang).
     * Mengembalikan jumlah yang dibuang. Melempar \DomainException bila batch tidak memenuhi syarat.
     */
    public function dispose(int $batchId, int $userId, ?string $notes = null, ?string $reference = null): int
    {
        return DB::transaction(function () use ($batchId, $userId, $notes, $reference) {
            $itemId = Batch::whereKey($batchId)->value('item_id');
            if (! $itemId) {
                throw new \DomainException('Batch tidak ditemukan.');
            }

            $item = Item::lockForUpdate()->findOrFail($itemId);
            $batch = Batch::lockForUpdate()->findOrFail($batchId);

            if ($batch->qty <= 0) {
                throw new \DomainException("Batch {$batch->batch_no} sudah tidak memiliki stok.");
            }
            if (! $batch->isExpired()) {
                throw new \DomainException("Batch {$batch->batch_no} belum kedaluwarsa, tidak dapat dibuang.");
            }

            $qty = $batch->qty;
            $batch->qty = 0;
            $batch->save();

            $item->stock = max(0, $item->stock - $qty);
            $item->save();

            StockMovement::create([
                'item_id' => $item->id,
                'batch_id' => $batch->id,
                'user_id' => $userId,
                'type' => StockMovement::TYPE_DISPOSE,
                'qty' => -$qty,
                'balance_after' => $item->stock,
                'unit_price' => (float) $batch->unit_price,
                'reference' => $reference ?: 'BUANG-ED',
                'notes' => $notes ?: 'Barang kedaluwarsa dibuang',
            ]);

            return $qty;
        });
    }
}
