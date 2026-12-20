<?php

namespace App\Http\Controllers;

use App\Models\Item;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RecapController extends Controller
{
    public function index(Request $request): View
    {
        [$month, $rows, $totals] = $this->build($request);

        return view('recap.index', [
            'month' => $month,
            'monthLabel' => Carbon::createFromFormat('!Y-m', $month)->translatedFormat('F Y'),
            'rows' => $rows,
            'totals' => $totals,
        ]);
    }

    public function download(Request $request): StreamedResponse
    {
        [$month, $rows] = $this->build($request);

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8
            fputcsv($out, ['Kode', 'Nama Barang', 'Satuan', 'Saldo Awal', 'Masuk', 'Keluar', 'Koreksi/Opname', 'Saldo Akhir'], ';');
            foreach ($rows as $r) {
                fputcsv($out, [$r['item']->code, $r['item']->name, $r['item']->unit, $r['opening'], $r['in'], $r['out'], $r['adjust'], $r['closing']], ';');
            }
            fclose($out);
        }, "rekap-stok-{$month}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Saldo awal = jumlah semua transaksi SEBELUM tanggal 1 bulan itu,
     * sehingga selalu sama dengan saldo akhir bulan sebelumnya.
     */
    private function build(Request $request): array
    {
        $request->validate(['month' => ['nullable', 'date_format:Y-m']]);
        $month = $request->query('month') ?: now()->format('Y-m');

        $start = Carbon::createFromFormat('!Y-m', $month)->startOfMonth()->toDateString();
        $end = Carbon::createFromFormat('!Y-m', $month)->endOfMonth()->toDateString();

        $agg = DB::table('stock_transactions')
            ->selectRaw("item_id,
                SUM(CASE WHEN transaction_date < ? THEN delta ELSE 0 END) AS opening,
                SUM(CASE WHEN transaction_date >= ? AND kind = 'in' THEN delta ELSE 0 END) AS total_in,
                SUM(CASE WHEN transaction_date >= ? AND kind = 'out' THEN -delta ELSE 0 END) AS total_out,
                SUM(CASE WHEN transaction_date >= ? AND kind IN ('correction','opname') THEN delta ELSE 0 END) AS adjust",
                [$start, $start, $start, $start])
            ->where('transaction_date', '<=', $end)
            ->groupBy('item_id')
            ->get()
            ->keyBy('item_id');

        $rows = [];
        $totals = ['in' => 0, 'out' => 0, 'adjust' => 0];

        foreach (Item::orderBy('code')->get() as $item) {
            $a = $agg->get($item->id);
            $opening = (int) ($a->opening ?? 0);
            $in = (int) ($a->total_in ?? 0);
            $out = (int) ($a->total_out ?? 0);
            $adjust = (int) ($a->adjust ?? 0);

            $rows[] = [
                'item' => $item,
                'opening' => $opening,
                'in' => $in,
                'out' => $out,
                'adjust' => $adjust,
                'closing' => $opening + $in - $out + $adjust,
            ];
            $totals['in'] += $in;
            $totals['out'] += $out;
            $totals['adjust'] += $adjust;
        }

        return [$month, $rows, $totals];
    }
}
