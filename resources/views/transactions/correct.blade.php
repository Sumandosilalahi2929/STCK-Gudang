@extends('layouts.app')
@section('title', 'Koreksi Transaksi')
@section('content')
<h1>Koreksi Transaksi #{{ $tx->id }}</h1>
<p class="sub">Transaksi lama tidak diubah. Koreksi dicatat sebagai baris baru supaya jejaknya tetap bisa ditelusuri.</p>

<div class="card form-card">
    <table>
        <tr><th style="width:38%">Barang</th><td>{{ $tx->item->label() }}</td></tr>
        <tr><th>Jenis</th><td><span class="badge {{ $tx->kind }}">{{ $tx->kindLabel() }}</span></td></tr>
        <tr><th>Tanggal</th><td>{{ $tx->dateLabel() }}</td></tr>
        <tr><th>Jumlah tercatat</th><td>{{ number_format($tx->quantity(), 0, ',', '.') }} {{ $tx->item->unit }}</td></tr>
        <tr><th>Jumlah saat ini <span class="hint">(setelah koreksi sebelumnya)</span></th><td><strong>{{ number_format($effective, 0, ',', '.') }} {{ $tx->item->unit }}</strong></td></tr>
        <tr><th>Dicatat oleh</th><td>{{ $tx->user->name }}, {{ $tx->created_at->format('d/m/Y H:i') }}</td></tr>
    </table>

    <form method="post" action="{{ route('transactions.correct.store', $tx) }}" data-once>
        @csrf
        <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', (string) \Illuminate\Support\Str::uuid()) }}">
        <input type="hidden" name="seen_effective" value="{{ old('seen_effective', $effective) }}">

        <label for="correct_quantity">Jumlah yang benar <span class="hint">(isi 0 untuk membatalkan seluruh transaksi)</span></label>
        <input type="number" id="correct_quantity" name="correct_quantity" min="0" step="1" inputmode="numeric" value="{{ old('correct_quantity') }}" required>

        <label for="transaction_date">Tanggal koreksi <span class="hint">(biasanya hari ini)</span></label>
        <input type="date" id="transaction_date" name="transaction_date" max="{{ now()->toDateString() }}" value="{{ old('transaction_date', now()->toDateString()) }}" required>

        <label for="reason">Alasan koreksi</label>
        <textarea id="reason" name="reason" maxlength="400" required placeholder="Contoh: salah ketik, seharusnya 80 bukan 100">{{ old('reason') }}</textarea>

        <div class="form-actions"><button type="submit" class="btn">Simpan Koreksi</button>
            <a href="{{ route('items.show', $tx->item_id) }}" class="btn secondary">Batal</a></div>
    </form>
</div>
@endsection
