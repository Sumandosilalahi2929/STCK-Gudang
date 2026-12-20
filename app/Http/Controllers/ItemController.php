<?php

namespace App\Http\Controllers;

use App\Exceptions\StockException;
use App\Models\Item;
use App\Models\StockTransaction;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ItemController extends Controller
{
    public function __construct(private StockService $stock)
    {
    }

    /** Beranda: daftar barang + saldo, barang menipis di atas. */
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $onlyLow = $request->boolean('low');

        $items = Item::query()
            ->when($q !== '', fn ($query) => $query->where(function ($w) use ($q) {
                $w->where('code', 'like', "%{$q}%")->orWhere('name', 'like', "%{$q}%");
            }))
            ->when($onlyLow, fn ($query) => $query->belowMinimum())
            ->orderBy('code')
            ->get();

        $summary = [
            'total' => Item::count(),
            'low' => Item::belowMinimum()->count(),
            'empty' => Item::where('balance', '<=', 0)->count(),
        ];

        return view('items.index', compact('items', 'q', 'onlyLow', 'summary'));
    }

    public function create(): View
    {
        return view('items.form', ['item' => new Item(), 'hasTransactions' => false]);
    }

    public function store(Request $request): RedirectResponse
    {
        // Formulir yang sama terkirim dua kali (klik ganda / sinyal putus): arahkan ke barang yang sudah jadi.
        $sent = (string) $request->input('idempotency_key');
        $already = $sent === '' ? null : StockTransaction::query()->where('idempotency_key', 'item-awal:'.$sent)->first();
        if ($already) {
            return redirect()->route('items.show', $already->item_id)->with('info', 'Barang ini sudah tersimpan sebelumnya. Tidak dibuat dua kali.');
        }

        $request->merge(['code' => strtoupper(trim((string) $request->input('code')))]);

        $data = $request->validate([
            'code' => ['required', 'string', 'max:30', 'regex:/^[A-Z0-9._\-\/]+$/', 'unique:items,code'],
            'name' => ['required', 'string', 'max:150'],
            'unit' => ['required', 'string', 'max:20'],
            'min_stock' => ['required', 'integer', 'min:0', 'max:1000000'],
            'initial_stock' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'initial_date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'idempotency_key' => ['required', 'regex:/^[A-Za-z0-9\-]{8,60}$/'],
        ]);

        $initial = (int) ($data['initial_stock'] ?? 0);

        try {
            // Barang dan stok awalnya dibuat satu paket: gagal salah satu, keduanya batal.
            $item = DB::transaction(function () use ($data, $initial, $request) {
                $item = Item::query()->create([
                    'code' => $data['code'],
                    'name' => trim($data['name']),
                    'unit' => trim($data['unit']),
                    'min_stock' => $data['min_stock'],
                    'balance' => 0,
                ]);

                if ($initial > 0) {
                    $this->stock->record(
                        itemId: $item->id,
                        kind: StockTransaction::KIND_IN,
                        delta: $initial,
                        date: $data['initial_date'] ?? now()->toDateString(),
                        userId: $request->user()->id,
                        key: 'item-awal:'.$data['idempotency_key'],
                        supplier: 'Saldo awal',
                        note: 'Saldo awal saat barang didaftarkan',
                    );
                }

                return $item;
            });
        } catch (StockException $e) {
            return back()->withInput()->withErrors(['stock' => $e->getMessage()]);
        }

        return redirect()->route('items.show', $item)->with('success', "Barang {$item->name} berhasil ditambahkan.");
    }

    public function edit(Item $item): View
    {
        return view('items.form', [
            'item' => $item,
            'hasTransactions' => $item->transactions()->exists(),
        ]);
    }

    public function update(Request $request, Item $item): RedirectResponse
    {
        $hasTransactions = $item->transactions()->exists();

        $rules = [
            'name' => ['required', 'string', 'max:150'],
            'unit' => ['required', 'string', 'max:20'],
            'min_stock' => ['required', 'integer', 'min:0', 'max:1000000'],
        ];

        // Kode barang dikunci setelah ada transaksi, supaya riwayat tetap konsisten.
        if (! $hasTransactions) {
            $request->merge(['code' => strtoupper(trim((string) $request->input('code')))]);
            $rules['code'] = ['required', 'string', 'max:30', 'regex:/^[A-Z0-9._\-\/]+$/', Rule::unique('items', 'code')->ignore($item->id)];
        }

        $data = $request->validate($rules);

        $item->fill(collect($data)->only(['code', 'name', 'unit', 'min_stock'])->all())->save();

        return redirect()->route('items.show', $item)->with('success', 'Data barang diperbarui.');
    }

    /** Riwayat transaksi satu barang lengkap dengan saldo berjalan dan siapa yang mencatat. */
    public function show(Request $request, Item $item): View
    {
        $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $from = $request->query('from');
        $to = $request->query('to');

        $all = $item->transactions()->with(['user', 'corrects'])
            ->orderBy('transaction_date')->orderBy('id')->get();

        $running = 0;
        $opening = 0;
        $rows = [];
        foreach ($all as $tx) {
            if ($from && $tx->transaction_date < $from) {
                $opening += $tx->delta;
            }
            $running += $tx->delta;
            if ($from && $tx->transaction_date < $from) {
                continue;
            }
            if ($to && $tx->transaction_date > $to) {
                continue;
            }
            $rows[] = ['tx' => $tx, 'balance' => $running];
        }

        $rows = array_reverse($rows); // terbaru di atas

        return view('items.show', [
            'item' => $item,
            'rows' => $rows,
            'from' => $from,
            'to' => $to,
            'opening' => $from ? $opening : null,
        ]);
    }
}
