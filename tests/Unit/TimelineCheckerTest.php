<?php

namespace Tests\Unit;

use App\Support\TimelineChecker;
use PHPUnit\Framework\TestCase;

class TimelineCheckerTest extends TestCase
{
    public function test_keluar_melebihi_saldo_ditolak(): void
    {
        $r = TimelineChecker::check(2, [], '2026-12-17', -3);

        $this->assertFalse($r['ok']);
        $this->assertSame('at_date', $r['problem']);
        $this->assertSame(2, $r['available']);
    }

    public function test_keluar_pas_saldo_diterima(): void
    {
        $this->assertTrue(TimelineChecker::check(2, [], '2026-12-17', -2)['ok']);
    }

    public function test_tanggal_mundur_yang_membuat_saldo_masa_depan_minus_ditolak(): void
    {
        // Saldo 10 sebelum 3 Des; ada keluar 8 di 5 Des. Keluar 5 di 3 Des membuat 5 Des menjadi -3.
        $r = TimelineChecker::check(10, [['date' => '2026-12-05', 'delta' => -8]], '2026-12-03', -5);

        $this->assertFalse($r['ok']);
        $this->assertSame('later', $r['problem']);
        $this->assertSame('2026-12-05', $r['date']);
        $this->assertSame(-3, $r['balance']);
    }

    public function test_tanggal_mundur_yang_aman_diterima(): void
    {
        $this->assertTrue(TimelineChecker::check(10, [['date' => '2026-12-05', 'delta' => -8]], '2026-12-03', -2)['ok']);
    }

    public function test_keluar_sebelum_barang_pernah_ada_ditolak(): void
    {
        $rows = [['date' => '2026-12-01', 'delta' => 10]];
        $this->assertFalse(TimelineChecker::check(0, $rows, '2026-11-30', -1)['ok']);
    }

    public function test_masuk_mundur_selalu_aman(): void
    {
        $rows = [['date' => '2026-12-01', 'delta' => 10], ['date' => '2026-12-05', 'delta' => -8]];
        $this->assertTrue(TimelineChecker::check(0, $rows, '2026-11-30', 5)['ok']);
    }

    public function test_transaksi_di_hari_yang_sama_dihitung_lebih_dulu(): void
    {
        $rows = [['date' => '2026-12-01', 'delta' => 10], ['date' => '2026-12-01', 'delta' => -8]];
        $r = TimelineChecker::check(0, $rows, '2026-12-01', -2);

        $this->assertTrue($r['ok']);
        $this->assertSame(2, $r['available']);
    }
}
