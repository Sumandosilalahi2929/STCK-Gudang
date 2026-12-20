<?php

namespace App\Http\Controllers;

use App\Exceptions\StockException;
use App\Models\Item;
use App\Models\StockTransaction;
use App\Models\User;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TransactionController extends Controller
{
    public function __construct(private StockService $stock)
    {
    }

    /** Log semua transaksi (audit): siapa mencatat apa dan kapan. */
    public function index(Request $request): View
    {
        $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
            'kind' => ['nullable', 'in:in,out,correction,opname'],
        ]);

        $transactions = StockTransaction::query()
            ->with(['item', 'user'])
            ->when($request->query('item'), fn ($q, $v) => $q->where('item_id', $v))
            ->when($request->query('kind'), fn ($q, $v) => $q->where('kind', $v))
            ->when($request->query('user'), fn ($q, $v) => $q->where('user_id', $v))
            ->when($request->query('from'), fn ($q, $v) => $q->where('transaction_date', '>=', $v))
            ->when($request->query('to'), fn ($q, $v) => $q->where('transaction_date', '<=', $v))
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('transactions.index', [
            'transactions' => $transactions,
            'items' => Item::orderBy('code')->get(),
            'users' => User::orderBy('name')->get(),
            'filters' => $request->only(['item', 'kind', 'user', 'from', 'to']),
        ]);
    }

    public function createIn(Request $request): View
    {
        return $this->form('in', $request);
    }

    public function createOut(Request $request): View
    {
        return $this->form('out', $request);
    }

    public function storeIn(Request $request): RedirectResponse
    {
        return $this->store($request, 'in');
    }

    public function storeOut(Request $request): RedirectResponse
    {
        return $this->store($request, 'out');
    }

    private function form(string $type, Request $request): View
    {
        return view('transactions.form', [
            'type' => $type,
            'items' => Item::orderBy('code')->get(),
            'selected' => $request->query('item'),
        ]);
    }

    private function store(Request $request, string $type): RedirectResponse
    {
        $partyLabel = $type === 'in' ? 'Nama supplier' : 'Tujuan';

        $data = $request->validate([
            'item_id' => ['required', 'exists:items,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'transaction_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'party' => ['required', 'string', 'max:150'],
            'note' => ['nullable', 'string', 'max:500'],
            'idempotency_key' => ['required', 'regex:/^[A-Za-z0-9\-]{8,60}$/'],
        ], [], ['party' => $partyLabel]);

        $qty = (int) $data['quantity'];

        try {
            [$tx, $duplicate] = $this->stock->record(
                itemId: (int) $data['item_id'],
                kind: $type,
                delta: $type === 'in' ? $qty : -$qty,
                date: $data['transaction_date'],
                userId: $request->user()->id,
                key: "{$type}:".$data['idempotency_key'],
                supplier: $type === 'in' ? trim($data['party']) : null,
                destination: $type === 'out' ? trim($data['party']) : null,
                note: isset($data['note']) ? trim($data['note']) : null,
            );
        } catch (StockException $e) {
            return back()->withInput()->withErrors(['stock' => $e->getMessage()]);
        }

        $route = $type === 'in' ? 'transactions.in' : 'transactions.out';

        if ($duplicate) {
            return redirect()->route($route)->with('info', 'Transaksi ini sudah tersimpan sebelumnya. Tidak dicatat dua kali.');
        }

        $item = $tx->item;
        $verb = $type === 'in' ? 'Barang masuk' : 'Barang keluar';

        return redirect()->route($route)->with('success',
            "{$verb} tersimpan: {$item->name} {$qty} {$item->unit}. Saldo sekarang ".number_format($item->balance, 0, ',', '.')." {$item->unit}."
        );
    }

    public function correctForm(StockTransaction $transaction): View|RedirectResponse
    {
        if (! in_array($transaction->kind, [StockTransaction::KIND_IN, StockTransaction::KIND_OUT], true)) {
            return redirect()->route('items.show', $transaction->item_id)
                ->with('info', 'Hanya transaksi masuk atau keluar yang bisa dikoreksi.');
        }

        $transaction->load(['item', 'user']);

        return view('transactions.correct', [
            'tx' => $transaction,
            'effective' => $transaction->effectiveQuantity(),
        ]);
    }

    public function correctStore(Request $request, StockTransaction $transaction): RedirectResponse
    {
        if (! in_array($transaction->kind, [StockTransaction::KIND_IN, StockTransaction::KIND_OUT], true)) {
            abort(422, 'Hanya transaksi masuk atau keluar yang bisa dikoreksi.');
        }

        $data = $request->validate([
            'correct_quantity' => ['required', 'integer', 'min:0', 'max:1000000'],
            'transaction_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'reason' => ['required', 'string', 'min:3', 'max:400'],
            'seen_effective' => ['required', 'integer'],
            'idempotency_key' => ['required', 'regex:/^[A-Za-z0-9\-]{8,60}$/'],
        ], [], ['correct_quantity' => 'Jumlah yang benar', 'reason' => 'Alasan koreksi']);

        $sign = $transaction->delta >= 0 ? 1 : -1;

        try {
            // Hitung selisih terhadap jumlah efektif saat ini (setelah koreksi sebelumnya).
            $effective = $transaction->effectiveQuantity();
            $delta = $sign * ((int) $data['correct_quantity'] - $effective);

            // Form kedaluwarsa: transaksi ini sudah dikoreksi orang lain sejak form dibuka.
            if ((int) $data['seen_effective'] !== $effective) {
                return back()->withInput()->withErrors(['stock' => "Transaksi ini baru saja dikoreksi (jumlah sekarang {$effective}). Buka ulang form koreksi supaya angkanya terbaru."]);
            }

            if ($delta === 0) {
                return back()->withInput()->withErrors(['stock' => "Jumlah yang benar sama dengan jumlah saat ini ({$effective}). Tidak ada yang perlu dikoreksi."]);
            }

            [$tx, $duplicate] = $this->stock->record(
                itemId: $transaction->item_id,
                kind: StockTransaction::KIND_CORRECTION,
                delta: $delta,
                date: $data['transaction_date'],
                userId: $request->user()->id,
                key: 'koreksi:'.$data['idempotency_key'],
                note: 'Koreksi transaksi #'.$transaction->id.': '.trim($data['reason']),
                correctsId: $transaction->id,
            );
        } catch (StockException $e) {
            return back()->withInput()->withErrors(['stock' => $e->getMessage()]);
        }

        $message = $duplicate
            ? 'Koreksi ini sudah tersimpan sebelumnya. Tidak dicatat dua kali.'
            : 'Koreksi tersimpan. Transaksi asli tetap ada di riwayat, dan koreksi dicatat sebagai baris baru.';

        return redirect()->route('items.show', $transaction->item_id)->with($duplicate ? 'info' : 'success', $message);
    }
}
