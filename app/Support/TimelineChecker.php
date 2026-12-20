<?php

namespace App\Support;

/**
 * Logika murni (tanpa database) untuk memastikan saldo TIDAK PERNAH minus
 * di titik waktu mana pun, termasuk di masa lalu, saat ada transaksi baru
 * (termasuk yang tanggalnya mundur).
 *
 * Urutan transaksi = (tanggal, id). Transaksi baru selalu punya id terbesar,
 * jadi ia berada setelah semua transaksi di tanggal yang sama.
 */
final class TimelineChecker
{
    /**
     * @param  int  $opening  Jumlah delta semua transaksi dengan tanggal SEBELUM $date
     * @param  array<int, array{date: string, delta: int}>  $rows  Transaksi existing bertanggal >= $date, urut (tanggal, id)
     * @param  string  $date  Tanggal transaksi baru (Y-m-d)
     * @param  int  $delta  Perubahan saldo transaksi baru
     * @return array{ok: bool, problem: ?string, date: ?string, balance: ?int, available: int}
     *         problem: null | 'at_date' (saldo minus tepat di tanggal transaksi) | 'later' (minus di tanggal setelahnya)
     *         available: saldo tersedia tepat sebelum transaksi baru
     */
    public static function check(int $opening, array $rows, string $date, int $delta): array
    {
        $running = $opening;
        $i = 0;
        $count = count($rows);

        // Transaksi existing di hari yang sama terjadi lebih dulu.
        while ($i < $count && $rows[$i]['date'] === $date) {
            $running += $rows[$i]['delta'];
            $i++;
        }

        $available = $running;
        $running += $delta;

        if ($running < 0) {
            return ['ok' => false, 'problem' => 'at_date', 'date' => $date, 'balance' => $running, 'available' => $available];
        }

        // Semua transaksi sesudahnya harus tetap menghasilkan saldo >= 0.
        for (; $i < $count; $i++) {
            $running += $rows[$i]['delta'];
            if ($running < 0) {
                return ['ok' => false, 'problem' => 'later', 'date' => $rows[$i]['date'], 'balance' => $running, 'available' => $available];
            }
        }

        return ['ok' => true, 'problem' => null, 'date' => null, 'balance' => null, 'available' => $available];
    }
}
