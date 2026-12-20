<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();          // kode barang, unik
            $table->string('name', 150);
            $table->string('unit', 20);                    // satuan: pcs, box, rim, ...
            $table->unsignedInteger('min_stock')->default(0);
            // Saldo berjalan. Hanya diubah oleh StockService di dalam transaksi DB
            // (dengan lock baris). Sumber kebenaran tetap tabel stock_transactions.
            $table->integer('balance')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('items');
    }
};
