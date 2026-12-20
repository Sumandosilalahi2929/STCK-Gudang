@extends('layouts.app')
@section('title', 'Riwayat '.$item->code)
@section('content')
<div class="page-head">
    <div>
        <h1>{{ $item->name }}</h1>
        <p class="sub">Kode <strong>{{ $item->code }}</strong>, satuan {{ $item->unit }} , stok minimum {{ number_format($item->min_stock, 0, ',', '.') }}</p>
    </div>
    <div class="actions">
        <a class="btn" href="{{ route('transactions.in', ['item' => $item->id]) }}">@include('partials.icon', ['n' => 'in']) Masuk</a>
        <a class="btn secondary" href="{{ route('transactions.out', ['item' => $item->id]) }}">@include('partials.icon', ['n' => 'out']) Keluar</a>
        @if (auth()->user()->isOwner()) <a class="btn secondary" href="{{ route('items.edit', $item) }}">@include('partials.icon', ['n' => 'pencil']) Ubah data</a> @endif
    </div>
</div>

<div class="card summary-card">
    <div><div class="n">{{ number_format($item->balance, 0, ',', '.') }} <small>{{ $item->unit }}</small></div><div class="l">Saldo sekarang</div></div>
    <div>
        @if ($item->isEmpty()) <span class="badge empty">Habis</span>
        @elseif ($item->isBelowMinimum()) <span class="badge low">Di bawah stok minimum</span>
        @else <span class="badge okb">Aman</span> @endif
    </div>
</div>

<form method="get" class="toolbar card">
    <div><label for="from">Dari tanggal</label><input type="date" id="from" name="from" value="{{ $from }}"></div>
    <div><label for="to">Sampai tanggal</label><input type="date" id="to" name="to" value="{{ $to }}"></div>
    <div style="flex:0 0 auto;min-width:0;"><button class="btn" type="submit">Tampilkan</button>
        @if ($from || $to) <a class="btn secondary" style="margin-left:6px" href="{{ route('items.show', $item) }}">Reset</a> @endif</div>
</form>
@if ($opening !== null) <p class="muted">Saldo sebelum {{ date('d/m/Y', strtotime($from)) }}: <strong>{{ number_format($opening, 0, ',', '.') }}</strong></p> @endif

<div class="table-wrap">
<table>
    <thead><tr><th>Tanggal</th><th>Jenis</th><th class="num">Masuk</th><th class="num">Keluar</th><th class="num">Saldo</th><th>Supplier / Tujuan</th><th>Keterangan</th><th>Dicatat oleh</th><th></th></tr></thead>
    <tbody>
    @forelse ($rows as $r)
        @php $tx = $r['tx']; @endphp
        <tr>
            <td style="white-space:nowrap">{{ $tx->dateLabel() }}<div class="hint">#{{ $tx->id }}</div></td>
            <td><span class="badge {{ $tx->kind }}">{{ $tx->kindLabel() }}</span></td>
            <td class="num">@if ($tx->delta > 0) <span class="plus">+{{ number_format($tx->delta, 0, ',', '.') }}</span> @endif</td>
            <td class="num">@if ($tx->delta < 0) <span class="minus">−{{ number_format(abs($tx->delta), 0, ',', '.') }}</span> @endif</td>
            <td class="num"><strong>{{ number_format($r['balance'], 0, ',', '.') }}</strong></td>
            <td>{{ $tx->party() }}</td>
            <td>{{ $tx->note }}</td>
            <td>{{ $tx->user->name }}<div class="hint">{{ $tx->created_at->format('d/m/Y H:i') }}</div></td>
            <td>@if (in_array($tx->kind, ['in', 'out'])) <a class="row-link" href="{{ route('transactions.correct', $tx) }}">Koreksi</a> @endif</td>
        </tr>
    @empty
        <tr><td colspan="9" class="empty-row">Belum ada transaksi pada periode ini.</td></tr>
    @endforelse
    </tbody>
</table>
</div>
<p class="hint mt">Saldo pada kolom "Saldo" dihitung berurutan menurut tanggal kejadian. Transaksi tidak bisa diubah atau dihapus; kesalahan dikoreksi lewat tautan "Koreksi".</p>
@endsection
