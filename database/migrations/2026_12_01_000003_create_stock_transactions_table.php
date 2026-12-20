<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Buku besar stok (ledger). Baris di tabel ini TIDAK PERNAH diubah atau dihapus.
 * Salah input dikoreksi dengan baris baru (kind = correction).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained('items')->restrictOnDelete();
            $table->string('kind', 12);                    // in | out | correction | opname
            $table->integer('delta');                      // perubahan saldo: + masuk, - keluar
            $table->date('transaction_date');              // tanggal kejadian (boleh mundur)
            $table->string('supplier', 150)->nullable();   // untuk barang masuk
            $table->string('destination', 150)->nullable();// untuk barang keluar
            $table->string('note', 500)->nullable();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete(); // siapa yang mencatat
            $table->foreignId('corrects_id')->nullable()->constrained('stock_transactions')->restrictOnDelete();
            // Kunci anti-dobel: satu kali "niat simpan" = satu kunci. Unik di level database.
            $table->string('idempotency_key', 100)->unique();
            $table->timestamp('created_at')->useCurrent(); // waktu pencatatan sebenarnya
            $table->index(['item_id', 'transaction_date', 'id']);
        });

        $this->protectLedger();
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_transactions');
    }

    /**
     * Pengaman tambahan di level database: UPDATE dan DELETE ditolak,
     * sehingga data tidak bisa diubah walau lewat SQL langsung.
     */
    private function protectLedger(): void
    {
        $message = 'Transaksi stok tidak boleh diubah atau dihapus. Buat transaksi koreksi.';
        $driver = DB::getDriverName();

        try {
            if ($driver === 'sqlite') {
                DB::unprepared("CREATE TRIGGER stock_transactions_no_update BEFORE UPDATE ON stock_transactions BEGIN SELECT RAISE(ABORT, '{$message}'); END;");
                DB::unprepared("CREATE TRIGGER stock_transactions_no_delete BEFORE DELETE ON stock_transactions BEGIN SELECT RAISE(ABORT, '{$message}'); END;");
            } elseif ($driver === 'mysql' || $driver === 'mariadb') {
                DB::unprepared("CREATE TRIGGER stock_transactions_no_update BEFORE UPDATE ON stock_transactions FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '{$message}'");
                DB::unprepared("CREATE TRIGGER stock_transactions_no_delete BEFORE DELETE ON stock_transactions FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '{$message}'");
            }
        } catch (\Throwable $e) {
            // Beberapa MySQL (binlog aktif, user non-SUPER) menolak CREATE TRIGGER.
            // Perlindungan di level model (StockTransaction) tetap berlaku.
            report($e);
        }
    }
};
