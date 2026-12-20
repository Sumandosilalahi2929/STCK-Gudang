@extends('layouts.app')
@section('title', 'Riwayat Transaksi')
@section('content')
<h1>Riwayat Semua Transaksi</h1>
<p class="sub">Catatan lengkap siapa mencatat apa dan kapan. Data di sini tidak bisa diubah atau dihapus.</p>

<form method="get" class="toolbar card">
    <div><label for="item">Barang</label>
        <select id="item" name="item"><option value="">Semua</option>
            @foreach ($items as $it) <option value="{{ $it->id }}" @selected(($filters['item'] ?? '') == $it->id)>{{ $it->code }} — {{ $it->name }}</option> @endforeach
        </select></div>
    <div><label for="kind">Jenis</label>
        <select id="kind" name="kind"><option value="">Semua</option>
            @foreach (['in' => 'Masuk', 'out' => 'Keluar', 'correction' => 'Koreksi', 'opname' => 'Opname'] as $k => $l)
                <option value="{{ $k }}" @selected(($filters['kind'] ?? '') === $k)>{{ $l }}</option> @endforeach
        </select></div>
    <div><label for="user">Petugas</label>
        <select id="user" name="user"><option value="">Semua</option>
            @foreach ($users as $u) <option value="{{ $u->id }}" @selected(($filters['user'] ?? '') == $u->id)>{{ $u->name }}</option> @endforeach
        </select></div>
    <div><label for="from">Dari tanggal</label><input type="date" id="from" name="from" value="{{ $filters['from'] ?? '' }}"></div>
    <div><label for="to">Sampai tanggal</label><input type="date" id="to" name="to" value="{{ $filters['to'] ?? '' }}"></div>
    <div style="flex:0 0 auto;min-width:0;"><button class="btn" type="submit">@include('partials.icon', ['n' => 'filter']) Filter</button>
        <a class="btn secondary" style="margin-left:6px" href="{{ route('transactions.index') }}">Reset</a></div>
</form>

<div class="table-wrap">
<table>
    <thead><tr><th>No.</th><th>Tanggal</th><th>Barang</th><th>Jenis</th><th class="num">Jumlah</th><th>Supplier / Tujuan</th><th>Keterangan</th><th>Dicatat oleh</th></tr></thead>
    <tbody>
    @forelse ($transactions as $tx)
        <tr>
            <td>#{{ $tx->id }}</td>
            <td style="white-space:nowrap">{{ $tx->dateLabel() }}</td>
            <td><a class="code" href="{{ route('items.show', $tx->item_id) }}">{{ $tx->item->code }}</a><div class="hint">{{ $tx->item->name }}</div></td>
            <td><span class="badge {{ $tx->kind }}">{{ $tx->kindLabel() }}</span></td>
            <td class="num">@if ($tx->delta > 0) <span class="plus">+{{ number_format($tx->delta, 0, ',', '.') }}</span> @else <span class="minus">−{{ number_format(abs($tx->delta), 0, ',', '.') }}</span> @endif {{ $tx->item->unit }}</td>
            <td>{{ $tx->party() }}</td>
            <td>{{ $tx->note }}</td>
            <td>{{ $tx->user->name }}<div class="hint">{{ $tx->created_at->format('d/m/Y H:i') }}</div></td>
        </tr>
    @empty
        <tr><td colspan="8" class="empty-row">Tidak ada transaksi yang cocok.</td></tr>
    @endforelse
    </tbody>
</table>
</div>
<div class="pager">{{ $transactions->links('pagination.simple') }}</div>
@endsection
