<?php

namespace Database\Seeders;

use App\Models\Item;
use App\Models\StockTransaction;
use App\Models\User;
use App\Services\StockService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class DatabaseSeeder extends Seeder
{
    public function run(StockService $stock): void
    {

        $users = [
            'hendra' => User::query()->create(['name' => 'Pak Hendra', 'email' => 'hendra@tokoatk.test', 'password' => 'password', 'role' => 'owner']),
            'budi' => User::query()->create(['name' => 'Budi (Petugas)', 'email' => 'budi@tokoatk.test', 'password' => 'password', 'role' => 'staff']),
            'sari' => User::query()->create(['name' => 'Sari (Petugas)', 'email' => 'sari@tokoatk.test', 'password' => 'password', 'role' => 'staff']),
            'agus' => User::query()->create(['name' => 'Agus (Petugas)', 'email' => 'agus@tokoatk.test', 'password' => 'password', 'role' => 'staff']),
        ];

        $start = Carbon::now()->subMonthsNoOverflow(2)->startOfMonth();

        $data = [
            ['ATK-001', 'Pulpen Hitam Standard', 'pcs', 50, [[2, 'in', 200, 'Saldo awal', 'budi'], [10, 'out', 60, 'Penjualan toko', 'sari'], [25, 'out', 40, 'Penjualan toko', 'agus'], [33, 'in', 100, 'CV Sinar Jaya', 'budi'], [45, 'out', 90, 'Pelanggan Kantor Notaris', 'sari'], [52, 'out', 30, 'Penjualan toko', 'agus']]],
            ['ATK-002', 'Pulpen Biru Standard', 'pcs', 50, [[2, 'in', 150, 'Saldo awal', 'budi'], [12, 'out', 70, 'Penjualan toko', 'sari'], [30, 'out', 50, 'Penjualan toko', 'agus'], [50, 'out', 20, 'Penjualan toko', 'sari']]],
            ['ATK-003', 'Buku Tulis 38 Lembar', 'pak', 20, [[2, 'in', 80, 'Saldo awal', 'budi'], [15, 'out', 25, 'Sekolah Dasar Harapan', 'agus'], [35, 'in', 60, 'PT Kertas Nusantara', 'sari'], [48, 'out', 30, 'Penjualan toko', 'budi']]],
            ['ATK-004', 'Kertas HVS A4 70gr', 'rim', 30, [[2, 'in', 100, 'Saldo awal', 'budi'], [8, 'out', 40, 'Pelanggan Kantor Notaris', 'agus'], [20, 'out', 35, 'Penjualan toko', 'sari'], [40, 'out', 20, 'Penjualan toko', 'budi']]],
            ['ATK-005', 'Map Plastik Folio', 'pcs', 40, [[2, 'in', 120, 'Saldo awal', 'budi'], [18, 'out', 50, 'Penjualan toko', 'sari'], [42, 'out', 40, 'Sekolah Dasar Harapan', 'agus']]],
            ['ATK-006', 'Lakban Bening 2 inch', 'roll', 12, [[2, 'in', 30, 'Saldo awal', 'budi'], [14, 'out', 15, 'Penjualan toko', 'agus'], [38, 'out', 15, 'Penjualan toko', 'sari']]],
            ['ATK-007', 'Spidol Whiteboard Hitam', 'pcs', 24, [[2, 'in', 48, 'Saldo awal', 'budi'], [20, 'out', 12, 'Penjualan toko', 'sari'], [36, 'in', 24, 'CV Sinar Jaya', 'agus'], [55, 'out', 10, 'Penjualan toko', 'budi']]],
            ['ATK-008', 'Stapler No. 10', 'pcs', 10, [[3, 'in', 20, 'Saldo awal', 'budi'], [22, 'out', 6, 'Penjualan toko', 'sari']]],
            ['ATK-009', 'Isi Staples No. 10', 'box', 30, [[3, 'in', 100, 'Saldo awal', 'budi'], [11, 'out', 25, 'Penjualan toko', 'agus'], [31, 'out', 30, 'Pelanggan Kantor Notaris', 'sari'], [47, 'out', 20, 'Penjualan toko', 'budi']]],
            ['ATK-010', 'Penghapus Putih', 'pcs', 30, [[3, 'in', 60, 'Saldo awal', 'budi'], [27, 'out', 20, 'Sekolah Dasar Harapan', 'agus']]],
            ['ATK-011', 'Penggaris Besi 30 cm', 'pcs', 10, [[3, 'in', 25, 'Saldo awal', 'budi'], [33, 'out', 8, 'Penjualan toko', 'sari']]],
            ['ATK-012', 'Amplop Coklat Folio', 'pak', 15, [[3, 'in', 40, 'Saldo awal', 'budi'], [16, 'out', 10, 'Penjualan toko', 'agus'], [44, 'out', 12, 'Penjualan toko', 'sari'], [50, 'in', 20, 'PT Kertas Nusantara', 'budi']]],
        ];

        $buku35 = null; // barang masuk yang nanti dikoreksi sebagai contoh

        foreach ($data as [$code, $name, $unit, $min, $events]) {
            $item = Item::query()->create(['code' => $code, 'name' => $name, 'unit' => $unit, 'min_stock' => $min, 'balance' => 0]);

            foreach ($events as $i => [$day, $type, $qty, $party, $who]) {
                $date = $start->copy()->addDays($day);
                Carbon::setTestNow($date->copy()->setTime(9 + ($i % 7), 15 + $i)); // jam pencatatan yang masuk akal

                [$tx] = $stock->record(
                    itemId: $item->id,
                    kind: $type,
                    delta: $type === 'in' ? $qty : -$qty,
                    date: $date->toDateString(),
                    userId: $users[$who]->id,
                    key: "seed:{$code}:{$i}",
                    supplier: $type === 'in' ? $party : null,
                    destination: $type === 'out' ? $party : null,
                    note: $party === 'Saldo awal' ? 'Saldo awal (pindahan dari Excel)' : null,
                );

                if ($code === 'ATK-003' && $day === 35) {
                    $buku35 = $tx;
                }
            }
        }

        // Contoh koreksi: barang masuk Buku Tulis salah ketik 60, seharusnya 50.
        $date = $start->copy()->addDays(36);
        Carbon::setTestNow($date->copy()->setTime(10, 5));
        $stock->record(
            itemId: $buku35->item_id,
            kind: StockTransaction::KIND_CORRECTION,
            delta: -10,
            date: $date->toDateString(),
            userId: $users['sari']->id,
            key: 'seed:koreksi:1',
            note: 'Koreksi transaksi #' . $buku35->id . ': salah ketik, seharusnya 50 bukan 60',
            correctsId: $buku35->id,
        );

        Carbon::setTestNow(); // kembalikan waktu normal
    }
}
