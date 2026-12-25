<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Batch yang dipilih pada baris tiket (null = otomatis FEFO).
        Schema::table('ticket_lines', function (Blueprint $table) {
            $table->foreignId('batch_id')->nullable()->after('item_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('ticket_lines', function (Blueprint $table) {
            if (Schema::getConnection()->getDriverName() !== 'sqlite') {
                $table->dropForeign(['batch_id']);
            }
            $table->dropColumn('batch_id');
        });
    }
};
