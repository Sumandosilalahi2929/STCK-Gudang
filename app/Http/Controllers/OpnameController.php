<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OpnameController extends Controller
{
    public function __construct(private StockService $stock)
    {
    }

    public function index(): View
    {
        return view('opname.index', ['items' => Item::orderBy('code')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'counts' => ['required', 'array'],
            'counts.*' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'note' => ['nullable', 'string', 'max:300'],
            'idempotency_key' => ['required', 'regex:/^[A-Za-z0-9\-]{8,60}$/'],
        ], [
            'counts.*.integer' => 'Hasil hitung fisik harus berupa angka bulat.',
            'counts.*.min' => 'Hasil hitung fisik tidak boleh minus.',
        ]);

        // Hanya baris yang diisi petugas yang diproses; kosong = tidak dihitung.
        $counts = [];
        foreach ($data['counts'] as $itemId => $value) {
            if ($value !== null && $value !== '') {
                $counts[(int) $itemId] = (int) $value;
            }
        }

        if ($counts === []) {
            return back()->withInput()->withErrors(['stock' => 'Isi hasil hitung fisik minimal satu barang.']);
        }

        $result = $this->stock->opname(
            counts: $counts,
            userId: $request->user()->id,
            batchKey: $data['idempotency_key'],
            note: $data['note'] ?? null,
            date: now()->toDateString(),
        );

        return redirect()->route('opname')->with('opname_result', [
            'adjusted' => collect($result['adjusted'])->map(fn ($r) => [
                'label' => $r['item']->label(),
                'unit' => $r['item']->unit,
                'system' => $r['system'],
                'physical' => $r['physical'],
                'diff' => $r['diff'],
            ])->all(),
            'same' => $result['same'],
            'duplicate' => $result['duplicate'],
        ]);
    }
}
