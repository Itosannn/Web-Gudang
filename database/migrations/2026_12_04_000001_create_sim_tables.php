<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('units', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('code', 20)->nullable()->unique();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreign('unit_id')->references('id')->on('units')->nullOnDelete();
        });

        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name');
            $table->string('category', 80)->default('Umum');
            $table->string('uom', 30)->default('pcs');
            $table->unsignedInteger('stock')->default(0);      // total seluruh batch
            $table->unsignedInteger('min_stock')->default(0);  // batas stok minimum
            $table->text('description')->nullable();
            $table->timestamps();
            $table->index('category');
        });

        Schema::create('batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained()->cascadeOnDelete();
            $table->string('batch_no', 60);
            $table->date('expiry_date')->nullable();
            $table->unsignedInteger('qty')->default(0);
            $table->date('received_at')->nullable();
            $table->timestamps();
            $table->index(['item_id', 'expiry_date']);
        });

        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->foreignId('unit_id')->constrained()->restrictOnDelete();
            $table->foreignId('requester_id')->constrained('users')->restrictOnDelete();
            $table->string('type', 20)->default('permintaan'); // permintaan | langsung
            $table->string('status', 30)->default('Menunggu'); // Menunggu | Selesai | Selesai Sebagian | Ditolak
            $table->text('notes')->nullable();
            $table->text('reject_reason')->nullable();
            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
            $table->index('status');
        });

        Schema::create('ticket_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained()->cascadeOnDelete();
            $table->foreignId('item_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('requested_qty');
            $table->unsignedInteger('approved_qty')->nullable();
            $table->timestamps();
        });

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained()->restrictOnDelete();
            $table->foreignId('batch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('ticket_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 10);          // in | out | adjust
            $table->integer('qty');              // bertanda: + masuk, - keluar
            $table->unsignedInteger('balance_after')->default(0); // saldo total item setelah mutasi
            $table->string('reference', 80)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['item_id', 'id']);
            $table->index('type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('ticket_lines');
        Schema::dropIfExists('tickets');
        Schema::dropIfExists('batches');
        Schema::dropIfExists('items');
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['unit_id']);
        });
        Schema::dropIfExists('units');
    }
};
