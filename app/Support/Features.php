<?php

namespace App\Support;

/**
 * Saklar fitur.
 *
 * POLI_PICK_BATCH
 *   false (Versi 1): Staf Poli tidak melihat batch/harga; permintaan selalu dikeluarkan otomatis (FEFO).
 *   true  (Versi 2): Staf Poli melihat harga tiap batch dan boleh memilih batch saat membuat permintaan.
 */
final class Features
{
    public const POLI_PICK_BATCH = true;
}
