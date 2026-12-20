@extends('layouts.app')
@section('title', 'Stok Barang')
@section('content')
<div class="page-head">
    <div><h1>Stok Barang</h1><p class="sub">Saldo terkini semua barang. Barang di bawah stok minimum ditandai kuning, yang habis ditandai merah.</p></div>
    @if (auth()->user()->isOwner()) <div class="actions"><a class="btn" href="{{ route('items.create') }}">@include('partials.icon', ['n' => 'plus']) Tambah Barang</a></div> @endif
</div>

<div class="grid cols3" style="margin-bottom:24px;">
    <div class="card stat"><span class="tile">@include('partials.icon', ['n' => 'layers'])</span><div><div class="n">{{ $summary['total'] }}</div><div class="l">Jenis barang</div></div></div>
    <a class="card stat warn" href="{{ route('dashboard', ['low' => 1]) }}"><span class="tile">@include('partials.icon', ['n' => 'alert'])</span><div><div class="n" style="color:var(--warn)">{{ $summary['low'] }}</div><div class="l">Di bawah stok minimum (klik untuk lihat)</div></div></a>
    <div class="card stat bad"><span class="tile">@include('partials.icon', ['n' => 'ban'])</span><div><div class="n" style="color:var(--bad)">{{ $summary['empty'] }}</div><div class="l">Stok habis</div></div></div>
</div>

<form method="get" class="toolbar card">
    <div><label for="q">Cari barang</label><input type="text" id="q" name="q" value="{{ $q }}" placeholder="Kode atau nama barang"></div>
    <div style="flex:0 0 auto;min-width:0;"><label class="check">
        <input type="checkbox" name="low" value="1" @checked($onlyLow)> Hanya yang menipis</label></div>
    <div style="flex:0 0 auto;min-width:0;display:flex;gap:8px;"><button class="btn" type="submit">@include('partials.icon', ['n' => 'search']) Terapkan</button>
        @if ($q !== '' || $onlyLow) <a href="{{ route('dashboard') }}" class="btn secondary">Reset</a> @endif</div>
</form>

<div class="table-wrap">
<table>
    <thead><tr><th>Kode</th><th>Nama barang</th><th class="num">Saldo</th><th>Satuan</th><th class="num">Stok min.</th><th>Level stok</th><th>Status</th><th></th></tr></thead>
    <tbody>
    @forelse ($items as $item)
        <tr class="{{ $item->isEmpty() ? 'empty' : ($item->isBelowMinimum() ? 'low' : '') }}">
            @php $lv = $item->isEmpty() ? 'empty' : ($item->isBelowMinimum() ? 'low' : 'ok'); $pct = $item->min_stock > 0 ? min(100, round($item->balance / ($item->min_stock * 2) * 100)) : 100; @endphp
            <td><a class="code" href="{{ route('items.show', $item) }}">{{ $item->code }}</a></td>
            <td class="item-name">{{ $item->name }}</td>
            <td class="num"><strong>{{ number_format($item->balance, 0, ',', '.') }}</strong></td>
            <td>{{ $item->unit }}</td>
            <td class="num">{{ number_format($item->min_stock, 0, ',', '.') }}</td>
            <td><div class="level {{ $lv }}" title="Saldo {{ $item->balance }} dari stok minimum {{ $item->min_stock }}"><i style="width:{{ max($pct, $item->isEmpty() ? 0 : 6) }}%"></i></div></td>
            <td>
                @if ($item->isEmpty()) <span class="badge empty">Habis</span>
                @elseif ($item->isBelowMinimum()) <span class="badge low">Di bawah minimum</span>
                @else <span class="badge okb">Aman</span> @endif
            </td>
            <td class="right"><a class="row-link" href="{{ route('items.show', $item) }}">Riwayat</a></td>
        </tr>
    @empty
        <tr><td colspan="8" class="empty-row">Tidak ada barang yang cocok.</td></tr>
    @endforelse
    </tbody>
</table>
</div>
@endsection
