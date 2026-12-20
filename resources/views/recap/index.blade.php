@extends('layouts.app')
@section('title', 'Rekap Bulanan')
@section('content')
<h1>Rekap Stok Bulanan</h1>
<p class="sub">Saldo awal, total masuk, total keluar, dan saldo akhir per barang. Saldo awal selalu sama dengan saldo akhir bulan sebelumnya.</p>

<form method="get" class="toolbar card">
    <div style="max-width:220px"><label for="month">Pilih bulan</label><input type="month" id="month" name="month" value="{{ $month }}" required></div>
    <div style="flex:0 0 auto;min-width:0;">
        <button class="btn" type="submit">Tampilkan</button>
        <a class="btn secondary" style="margin-left:6px" href="{{ route('recap.download', ['month' => $month]) }}">@include('partials.icon', ['n' => 'download']) Unduh untuk Excel (CSV)</a>
    </div>
</form>

<h2 style="margin-top:8px">{{ $monthLabel }}</h2>
<div class="table-wrap">
<table>
    <thead><tr><th>Kode</th><th>Nama Barang</th><th>Satuan</th><th class="num">Saldo Awal</th><th class="num">Masuk</th><th class="num">Keluar</th><th class="num">Koreksi / Opname</th><th class="num">Saldo Akhir</th></tr></thead>
    <tbody>
    @foreach ($rows as $r)
        <tr>
            <td><a class="code" href="{{ route('items.show', $r['item']) }}">{{ $r['item']->code }}</a></td>
            <td>{{ $r['item']->name }}</td>
            <td>{{ $r['item']->unit }}</td>
            <td class="num">{{ number_format($r['opening'], 0, ',', '.') }}</td>
            <td class="num">{{ $r['in'] ? '+'.number_format($r['in'], 0, ',', '.') : '0' }}</td>
            <td class="num">{{ $r['out'] ? '−'.number_format($r['out'], 0, ',', '.') : '0' }}</td>
            <td class="num">{{ $r['adjust'] > 0 ? '+' : ($r['adjust'] < 0 ? '−' : '') }}{{ number_format(abs($r['adjust']), 0, ',', '.') }}</td>
            <td class="num"><strong>{{ number_format($r['closing'], 0, ',', '.') }}</strong></td>
        </tr>
    @endforeach
    </tbody>
</table>
</div>
<p class="hint mt">Saldo Akhir = Saldo Awal + Masuk − Keluar + Koreksi/Opname. Jika ada transaksi bertanggal mundur yang dicatat setelah rekap dicetak, angka bulan itu ikut menyesuaikan.</p>
@endsection
