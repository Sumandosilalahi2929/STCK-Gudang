<?php

namespace App\Console\Commands;

use App\Models\Item;
use App\Models\StockTransaction;
use Illuminate\Console\Command;

class ReconcileStock extends Command
{
    protected $signature = 'stok:cek';

    protected $description = 'Cek apakah saldo setiap barang sama dengan jumlah seluruh transaksinya dan tidak ada saldo minus.';

    public function handle(): int
    {
        $bad = 0;

        foreach (Item::orderBy('code')->get() as $item) {
            $ledger = (int) StockTransaction::where('item_id', $item->id)->sum('delta');

            // Telusuri urutan waktu: tidak boleh ada titik yang minus.
            $running = 0;
            $minimum = 0;
            foreach (StockTransaction::where('item_id', $item->id)->orderBy('transaction_date')->orderBy('id')->get(['delta']) as $tx) {
                $running += $tx->delta;
                $minimum = min($minimum, $running);
            }

            if ($ledger !== $item->balance || $minimum < 0) {
                $bad++;
                $this->error("{$item->code}: saldo tersimpan {$item->balance}, hasil hitung transaksi {$ledger}, saldo terendah {$minimum}");
            }
        }

        if ($bad === 0) {
            $this->info('Semua saldo cocok dengan buku besar dan tidak ada saldo minus.');

            return self::SUCCESS;
        }

        return self::FAILURE;
    }
}
