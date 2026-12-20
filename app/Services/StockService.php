<?php

namespace App\Services;

use App\Exceptions\StockException;
use App\Models\Item;
use App\Models\StockTransaction;
use App\Support\TimelineChecker;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Satu-satunya pintu untuk mencatat pergerakan stok.
 *
 * Jaminan:
 *  1. Saldo tidak pernah minus di titik waktu mana pun (termasuk tanggal mundur).
 *  2. Tidak ada transaksi dobel: kunci idempotensi unik + dicek di dalam lock.
 *  3. Dua petugas bersamaan pada barang yang sama diproses bergantian
 *     (lock baris barang + transaksi DB), jadi hanya satu yang bisa mengambil stok terakhir.
 */
class StockService
{
    /**
     * @return array{0: StockTransaction, 1: bool} [transaksi, apakahDuplikat]
     *
     * @throws StockException
     */
    public function record(
        int $itemId,
        string $kind,
        int $delta,
        string $date,
        int $userId,
        string $key,
        ?string $supplier = null,
        ?string $destination = null,
        ?string $note = null,
        ?int $correctsId = null,
    ): array {
        if ($delta === 0) {
            throw new StockException('Jumlah tidak boleh nol.');
        }

        try {
            return DB::transaction(function () use ($itemId, $kind, $delta, $date, $userId, $key, $supplier, $destination, $note, $correctsId) {
                // 1) Kunci baris barang: transaksi lain pada barang ini menunggu di sini.
                $item = Item::query()->whereKey($itemId)->lockForUpdate()->firstOrFail();

                // 2) Sudah pernah tersimpan dengan kunci yang sama? Anggap berhasil, jangan catat lagi.
                $existing = StockTransaction::query()->where('idempotency_key', $key)->first();
                if ($existing) {
                    $existing->setRelation('item', $item);

                    return [$existing, true];
                }

                // 3) Pastikan tidak ada titik waktu yang saldonya minus.
                $this->assertTimeline($item, $date, $delta);

                // 4) Catat di buku besar, lalu perbarui saldo berjalan.
                $tx = StockTransaction::query()->create([
                    'item_id' => $item->id,
                    'kind' => $kind,
                    'delta' => $delta,
                    'transaction_date' => $date,
                    'supplier' => $supplier,
                    'destination' => $destination,
                    'note' => $note,
                    'user_id' => $userId,
                    'corrects_id' => $correctsId,
                    'idempotency_key' => $key,
                ]);

                $item->balance = $item->balance + $delta;
                $item->save();

                $tx->setRelation('item', $item);

                return [$tx, false];
            }, 3);
        } catch (UniqueConstraintViolationException $e) {
            // Dua permintaan dengan kunci sama lolos bersamaan: yang kalah dianggap duplikat.
            $existing = StockTransaction::query()->where('idempotency_key', $key)->first();
            if ($existing) {
                $existing->setRelation('item', Item::query()->find($itemId));

                return [$existing, true];
            }
            throw $e;
        }
    }

    /**
     * Stock opname: petugas memasukkan hasil hitung fisik; sistem membuat
     * transaksi penyesuaian sebesar selisihnya.
     *
     * @param  array<int, int>  $counts  [item_id => jumlah fisik]
     * @return array{adjusted: array<int, array>, same: int, duplicate: int}
     */
    public function opname(array $counts, int $userId, string $batchKey, ?string $note, string $date): array
    {
        ksort($counts); // urutan lock konsisten → tidak saling deadlock

        return DB::transaction(function () use ($counts, $userId, $batchKey, $note, $date) {
            $result = ['adjusted' => [], 'same' => 0, 'duplicate' => 0];

            foreach ($counts as $itemId => $physical) {
                $item = Item::query()->whereKey($itemId)->lockForUpdate()->first();
                if (! $item) {
                    continue;
                }

                $key = "opname:{$batchKey}:{$itemId}";
                if (StockTransaction::query()->where('idempotency_key', $key)->exists()) {
                    $result['duplicate']++;

                    continue;
                }

                $system = (int) StockTransaction::query()->where('item_id', $item->id)->sum('delta');
                $diff = $physical - $system;

                if ($diff === 0) {
                    $result['same']++;

                    continue;
                }

                // Opname selalu di tanggal terbaru, sehingga saldo akhirnya = hitungan fisik (>= 0).
                $tx = StockTransaction::query()->create([
                    'item_id' => $item->id,
                    'kind' => StockTransaction::KIND_OPNAME,
                    'delta' => $diff,
                    'transaction_date' => $date,
                    'note' => trim("Stock opname: sistem {$system}, fisik {$physical}. ".($note ?? '')),
                    'user_id' => $userId,
                    'idempotency_key' => $key,
                ]);

                $item->balance = $physical;
                $item->save();

                $result['adjusted'][] = [
                    'item' => $item,
                    'system' => $system,
                    'physical' => $physical,
                    'diff' => $diff,
                    'tx' => $tx,
                ];
            }

            return $result;
        }, 3);
    }

    /**
     * @throws StockException
     */
    private function assertTimeline(Item $item, string $date, int $delta): void
    {
        $opening = (int) StockTransaction::query()
            ->where('item_id', $item->id)
            ->where('transaction_date', '<', $date)
            ->sum('delta');

        $rows = StockTransaction::query()
            ->where('item_id', $item->id)
            ->where('transaction_date', '>=', $date)
            ->orderBy('transaction_date')
            ->orderBy('id')
            ->get(['transaction_date', 'delta'])
            ->map(fn ($r) => ['date' => (string) $r->transaction_date, 'delta' => (int) $r->delta])
            ->all();

        $check = TimelineChecker::check($opening, $rows, $date, $delta);

        if ($check['ok']) {
            return;
        }

        $nama = "{$item->name} ({$item->code})";
        $fmt = fn (int $n) => number_format($n, 0, ',', '.');
        $tgl = fn (string $d) => date('d/m/Y', strtotime($d));

        if ($check['problem'] === 'at_date') {
            $isToday = $date === now()->toDateString();
            $when = $isToday ? 'saat ini' : 'pada '.$tgl($date);
            if ($delta < 0) {
                throw new StockException(
                    "Stok {$nama} tidak cukup. Saldo {$when} hanya {$fmt($check['available'])} {$item->unit}, "
                    ."sedangkan jumlah yang dikurangi {$fmt(abs($delta))} {$item->unit}."
                );
            }
            throw new StockException("Transaksi ditolak: saldo {$nama} {$when} akan menjadi minus ({$fmt($check['balance'])}).");
        }

        throw new StockException(
            "Transaksi ditolak: dengan tanggal {$tgl($date)}, saldo {$nama} pada {$tgl($check['date'])} akan menjadi minus "
            ."({$fmt($check['balance'])} {$item->unit}) karena sudah ada pengeluaran sesudah tanggal itu. "
            .'Periksa kembali tanggal atau jumlahnya.'
        );
    }
}
