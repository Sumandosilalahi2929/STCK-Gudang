<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\StockTransaction;
use App\Models\User;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

/**
 * Menguji empat hal yang harus bisa dipercaya Pak Hendra + masalah lanjutan.
 */
class StockTest extends TestCase
{
    use RefreshDatabase;

    private User $staff;
    private User $owner;
    private Item $item;

    protected function setUp(): void
    {
        parent::setUp();
        $this->staff = User::factory()->create(['name' => 'Budi']);
        $this->owner = User::factory()->owner()->create(['name' => 'Pak Hendra']);
        $this->item = Item::create(['code' => 'ATK-001', 'name' => 'Pulpen', 'unit' => 'pcs', 'min_stock' => 5, 'balance' => 0]);
    }

    private function masuk(int $qty, ?string $date = null, ?string $key = null, ?User $by = null)
    {
        return $this->actingAs($by ?? $this->staff)->post(route('transactions.in.store'), [
            'item_id' => $this->item->id,
            'quantity' => $qty,
            'transaction_date' => $date ?? now()->toDateString(),
            'party' => 'CV Sinar Jaya',
            'idempotency_key' => $key ?? (string) \Illuminate\Support\Str::uuid(),
        ]);
    }

    private function keluar(int $qty, ?string $date = null, ?string $key = null, ?User $by = null)
    {
        return $this->actingAs($by ?? $this->staff)->post(route('transactions.out.store'), [
            'item_id' => $this->item->id,
            'quantity' => $qty,
            'transaction_date' => $date ?? now()->toDateString(),
            'party' => 'Penjualan toko',
            'idempotency_key' => $key ?? (string) \Illuminate\Support\Str::uuid(),
        ]);
    }

    public function test_tamu_harus_login(): void
    {
        $this->get('/')->assertRedirect(route('login'));
    }

    public function test_barang_keluar_melebihi_saldo_ditolak_dengan_pesan_jelas(): void
    {
        $this->masuk(10);

        $this->keluar(11)->assertSessionHasErrors('stock');

        $this->assertSame(10, $this->item->fresh()->balance);
        $this->assertSame(1, StockTransaction::count());
        $this->assertStringContainsString('tidak cukup', session('errors')->first('stock'));
    }

    public function test_barang_keluar_sama_dengan_saldo_diterima_dan_saldo_nol(): void
    {
        $this->masuk(10);
        $this->keluar(10)->assertSessionDoesntHaveErrors();

        $this->assertSame(0, $this->item->fresh()->balance);
    }

    public function test_tombol_simpan_ditekan_berkali_kali_tidak_membuat_transaksi_dobel(): void
    {
        $key = 'kunci-form-masuk-0001';

        foreach (range(1, 5) as $_) {
            $this->masuk(10, null, $key)->assertSessionDoesntHaveErrors();
        }

        $this->assertSame(1, StockTransaction::count());
        $this->assertSame(10, $this->item->fresh()->balance);
    }

    public function test_barang_keluar_berkali_kali_dengan_kunci_sama_hanya_memotong_sekali(): void
    {
        $this->masuk(10);
        $key = 'kunci-form-keluar-0001';

        foreach (range(1, 4) as $_) {
            $this->keluar(4, null, $key)->assertSessionDoesntHaveErrors();
        }

        $this->assertSame(6, $this->item->fresh()->balance);
        $this->assertSame(2, StockTransaction::count());
    }

    public function test_dua_petugas_mengeluarkan_stok_terakhir_hanya_satu_berhasil(): void
    {
        $this->masuk(1);
        $other = User::factory()->create();

        $this->keluar(1, null, 'petugas-satu-0001', $this->staff)->assertSessionDoesntHaveErrors();
        $this->keluar(1, null, 'petugas-dua-0002', $other)->assertSessionHasErrors('stock');

        $this->assertSame(0, $this->item->fresh()->balance);
        $this->assertSame(1, StockTransaction::where('kind', 'out')->count());
    }

    public function test_transaksi_tercatat_dengan_nama_pencatat(): void
    {
        $this->masuk(5);

        $tx = StockTransaction::first();
        $this->assertSame($this->staff->id, $tx->user_id);
        $this->assertNotNull($tx->created_at);
    }

    public function test_transaksi_tidak_bisa_diubah_atau_dihapus(): void
    {
        $this->masuk(5);
        $tx = StockTransaction::first();

        try {
            $tx->update(['delta' => 999]);
            $this->fail('Update seharusnya ditolak.');
        } catch (LogicException $e) {
            $this->assertStringContainsString('koreksi', $e->getMessage());
        }

        try {
            $tx->delete();
            $this->fail('Delete seharusnya ditolak.');
        } catch (LogicException $e) {
            $this->assertStringContainsString('koreksi', $e->getMessage());
        }

        $this->assertSame(5, StockTransaction::first()->delta);
    }

    public function test_tanggal_mundur_yang_membuat_saldo_masa_lalu_minus_ditolak(): void
    {
        $d1 = now()->subDays(10)->toDateString();
        $d5 = now()->subDays(5)->toDateString();
        $d3 = now()->subDays(7)->toDateString();

        $this->masuk(10, $d1);
        $this->keluar(8, $d5);

        // Mengeluarkan 5 di hari ke-7 lalu membuat saldo hari ke-5 menjadi -3.
        $this->keluar(5, $d3)->assertSessionHasErrors('stock');
        $this->assertSame(2, $this->item->fresh()->balance);

        // Mengeluarkan 2 aman.
        $this->keluar(2, $d3)->assertSessionDoesntHaveErrors();
        $this->assertSame(0, $this->item->fresh()->balance);
    }

    public function test_tanggal_masa_depan_ditolak(): void
    {
        $this->masuk(5, now()->addDay()->toDateString())->assertSessionHasErrors('transaction_date');
        $this->assertSame(0, StockTransaction::count());
    }

    public function test_koreksi_dicatat_sebagai_transaksi_baru_dan_asli_tidak_berubah(): void
    {
        $this->masuk(100);
        $original = StockTransaction::first();

        $this->actingAs($this->staff)->post(route('transactions.correct.store', $original), [
            'correct_quantity' => 80,
            'transaction_date' => now()->toDateString(),
            'reason' => 'Salah ketik',
            'seen_effective' => 100,
            'idempotency_key' => 'kunci-koreksi-0001',
        ])->assertSessionDoesntHaveErrors();

        $this->assertSame(80, $this->item->fresh()->balance);
        $this->assertSame(2, StockTransaction::count());
        $this->assertSame(100, $original->fresh()->delta);

        $correction = StockTransaction::where('kind', 'correction')->first();
        $this->assertSame(-20, $correction->delta);
        $this->assertSame($original->id, $correction->corrects_id);
        $this->assertSame(80, $original->fresh()->effectiveQuantity());
    }

    public function test_koreksi_dikirim_dobel_hanya_tercatat_sekali(): void
    {
        $this->masuk(100);
        $original = StockTransaction::first();
        $payload = ['correct_quantity' => 90, 'transaction_date' => now()->toDateString(), 'reason' => 'Salah ketik', 'seen_effective' => 100, 'idempotency_key' => 'kunci-koreksi-0002'];

        $this->actingAs($this->staff)->post(route('transactions.correct.store', $original), $payload);
        $this->actingAs($this->staff)->post(route('transactions.correct.store', $original), $payload);

        $this->assertSame(1, StockTransaction::where('kind', 'correction')->count());
        $this->assertSame(90, $this->item->fresh()->balance);
    }

    public function test_koreksi_yang_membuat_saldo_minus_ditolak(): void
    {
        $this->masuk(100);
        $this->keluar(90);
        $original = StockTransaction::where('kind', 'in')->first();

        // Mengurangi barang masuk jadi 50 berarti saldo menjadi 100-90-50 = -40.
        $this->actingAs($this->staff)->post(route('transactions.correct.store', $original), [
            'correct_quantity' => 50,
            'transaction_date' => now()->toDateString(),
            'reason' => 'Salah ketik',
            'seen_effective' => 100,
            'idempotency_key' => 'kunci-koreksi-0003',
        ])->assertSessionHasErrors('stock');

        $this->assertSame(10, $this->item->fresh()->balance);
    }

    public function test_opname_membuat_penyesuaian_sebesar_selisih_dan_aman_dikirim_ulang(): void
    {
        $this->masuk(10);
        $payload = ['counts' => [$this->item->id => 7], 'idempotency_key' => 'kunci-opname-0001'];

        $this->actingAs($this->staff)->post(route('opname.store'), $payload)->assertSessionDoesntHaveErrors();
        $this->actingAs($this->staff)->post(route('opname.store'), $payload);

        $adj = StockTransaction::where('kind', 'opname')->get();
        $this->assertCount(1, $adj);
        $this->assertSame(-3, $adj->first()->delta);
        $this->assertSame(7, $this->item->fresh()->balance);
    }

    public function test_rekap_bulanan_saldo_awal_sama_dengan_saldo_akhir_bulan_lalu(): void
    {
        $lastMonth = now()->subMonthNoOverflow()->startOfMonth();
        $thisMonth = now()->startOfMonth();

        $this->masuk(50, $lastMonth->copy()->addDays(2)->toDateString());
        $this->keluar(20, $lastMonth->copy()->addDays(9)->toDateString());
        $this->masuk(30, $thisMonth->toDateString());

        $rekapLalu = $this->actingAs($this->staff)->get(route('recap', ['month' => $lastMonth->format('Y-m')]))->viewData('rows')[0];
        $rekapIni = $this->actingAs($this->staff)->get(route('recap', ['month' => $thisMonth->format('Y-m')]))->viewData('rows')[0];

        $this->assertSame(0, $rekapLalu['opening']);
        $this->assertSame(50, $rekapLalu['in']);
        $this->assertSame(20, $rekapLalu['out']);
        $this->assertSame(30, $rekapLalu['closing']);

        $this->assertSame($rekapLalu['closing'], $rekapIni['opening']);
        $this->assertSame(60, $rekapIni['closing']);
        $this->assertSame($this->item->fresh()->balance, $rekapIni['closing']);
    }

    public function test_petugas_tidak_bisa_kelola_barang_tapi_pemilik_bisa(): void
    {
        $this->actingAs($this->staff)->get(route('items.create'))->assertForbidden();
        $this->actingAs($this->owner)->get(route('items.create'))->assertOk();
    }

    public function test_barang_di_bawah_minimum_terlihat_di_beranda(): void
    {
        $this->masuk(3); // minimum 5

        $this->actingAs($this->staff)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Di bawah minimum');
    }

    public function test_saldo_tersimpan_selalu_sama_dengan_jumlah_transaksi(): void
    {
        $this->masuk(20);
        $this->keluar(7);
        $this->masuk(5, now()->subDays(3)->toDateString());
        $this->keluar(1, now()->subDay()->toDateString());

        $this->assertSame((int) StockTransaction::sum('delta'), $this->item->fresh()->balance);
        $this->artisan('stok:cek')->assertExitCode(0);
    }

    public function test_service_menolak_jumlah_nol(): void
    {
        $this->expectException(\App\Exceptions\StockException::class);
        app(StockService::class)->record($this->item->id, 'in', 0, now()->toDateString(), $this->staff->id, 'kunci-nol-0001');
    }
}
