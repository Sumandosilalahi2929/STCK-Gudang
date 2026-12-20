@extends('layouts.app')
@section('title', $item->exists ? 'Ubah Barang' : 'Tambah Barang')
@section('content')
<h1>{{ $item->exists ? 'Ubah Barang' : 'Tambah Barang' }}</h1>
<p class="sub">{{ $item->exists ? 'Ubah data barang. Saldo stok hanya berubah lewat transaksi.' : 'Daftarkan barang baru. Stok awal bisa langsung diisi di bawah.' }}</p>

<div class="card form-card">
<form method="post" action="{{ $item->exists ? route('items.update', $item) : route('items.store') }}" data-once>
    @csrf
    @if ($item->exists) @method('PUT') @endif
    <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', (string) \Illuminate\Support\Str::uuid()) }}">

    <label for="code">Kode barang <span class="hint">(unik, contoh: ATK-001)</span></label>
    @if ($hasTransactions)
        <input type="text" id="code" value="{{ $item->code }}" disabled>
        <div class="hint">Kode dikunci karena barang ini sudah punya riwayat transaksi.</div>
    @else
        <input type="text" id="code" name="code" value="{{ old('code', $item->code) }}" required maxlength="30" style="text-transform:uppercase">
    @endif

    <label for="name">Nama barang</label>
    <input type="text" id="name" name="name" value="{{ old('name', $item->name) }}" required maxlength="150">

    <div class="row">
        <div>
            <label for="unit">Satuan</label>
            <input type="text" id="unit" name="unit" list="units" value="{{ old('unit', $item->unit) }}" required maxlength="20">
            <datalist id="units"><option>pcs</option><option>box</option><option>pak</option><option>rim</option><option>lusin</option><option>buah</option><option>roll</option></datalist>
        </div>
        <div>
            <label for="min_stock">Stok minimum <span class="hint">(peringatan jika saldo di bawah ini)</span></label>
            <input type="number" id="min_stock" name="min_stock" min="0" step="1" value="{{ old('min_stock', $item->min_stock ?? 0) }}" required>
        </div>
    </div>

    @unless ($item->exists)
    <h2 style="margin-top:28px">Stok awal <span class="hint">(opsional)</span></h2>
    <p class="hint" style="margin-top:0">Isi jika barang ini sudah ada di gudang. Akan tercatat sebagai barang masuk "Saldo awal".</p>
    <div class="row">
        <div><label for="initial_stock">Jumlah stok awal</label>
            <input type="number" id="initial_stock" name="initial_stock" min="0" step="1" value="{{ old('initial_stock', 0) }}"></div>
        <div><label for="initial_date">Tanggal stok awal</label>
            <input type="date" id="initial_date" name="initial_date" max="{{ now()->toDateString() }}" value="{{ old('initial_date', now()->toDateString()) }}"></div>
    </div>
    @endunless

    <div class="form-actions"><button type="submit" class="btn">Simpan</button>
        <a href="{{ $item->exists ? route('items.show', $item) : route('dashboard') }}" class="btn secondary">Batal</a></div>
</form>
</div>
@endsection
