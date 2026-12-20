@extends('layouts.app')
@php $isIn = $type === 'in'; @endphp
@section('title', $isIn ? 'Barang Masuk' : 'Barang Keluar')
@section('content')
<h1>{{ $isIn ? 'Catat Barang Masuk' : 'Catat Barang Keluar' }}</h1>
<p class="sub">{{ $isIn ? 'Isi saat barang dari supplier tiba di gudang.' : 'Isi saat barang diambil dari gudang. Jumlah tidak boleh melebihi saldo.' }}</p>

<div class="card form-card">
<form method="post" action="{{ $isIn ? route('transactions.in.store') : route('transactions.out.store') }}" data-once>
    @csrf
    {{-- Kunci anti-dobel: satu formulir = satu kunci. Kirim ulang karena sinyal putus tidak membuat transaksi ganda. --}}
    <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', (string) \Illuminate\Support\Str::uuid()) }}">

    <label for="item_id">Barang</label>
    <select id="item_id" name="item_id" required data-filterable>
        <option value="">— Pilih barang —</option>
        @foreach ($items as $it)
            <option value="{{ $it->id }}" @selected(old('item_id', $selected) == $it->id)>{{ $it->code }} — {{ $it->name }} (saldo {{ number_format($it->balance, 0, ',', '.') }} {{ $it->unit }})</option>
        @endforeach
    </select>

    <div class="row">
        <div><label for="quantity">Jumlah</label>
            <input type="number" id="quantity" name="quantity" min="1" step="1" inputmode="numeric" value="{{ old('quantity') }}" required></div>
        <div><label for="transaction_date">Tanggal kejadian <span class="hint">(boleh mundur)</span></label>
            <input type="date" id="transaction_date" name="transaction_date" max="{{ now()->toDateString() }}" value="{{ old('transaction_date', now()->toDateString()) }}" required></div>
    </div>

    <label for="party">{{ $isIn ? 'Nama supplier' : 'Tujuan' }} <span class="hint">{{ $isIn ? '(contoh: CV Sinar Jaya)' : '(contoh: Penjualan toko, Pelanggan Pak Budi, Retur)' }}</span></label>
    <input type="text" id="party" name="party" value="{{ old('party') }}" maxlength="150" required>

    <label for="note">Keterangan <span class="hint">(opsional)</span></label>
    <textarea id="note" name="note" maxlength="500">{{ old('note') }}</textarea>

    <div class="form-actions"><button type="submit" class="btn">@include('partials.icon', ['n' => $isIn ? 'in' : 'out']) {{ $isIn ? 'Simpan Barang Masuk' : 'Simpan Barang Keluar' }}</button></div>
</form>
</div>
@endsection
