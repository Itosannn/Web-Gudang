<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Harga satuan (Rp) per batch = harga beli. Nilai persediaan = qty x harga.
        Schema::table('batches', function (Blueprint $table) {
            $table->decimal('unit_price', 15, 2)->default(0)->after('qty');
        });

        // Harga satuan pada saat mutasi terjadi (dasar laporan keuangan).
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->decimal('unit_price', 15, 2)->default(0)->after('balance_after');
        });
    }

    public function down(): void
    {
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->dropColumn('unit_price');
        });
        Schema::table('batches', function (Blueprint $table) {
            $table->dropColumn('unit_price');
        });
    }
};
