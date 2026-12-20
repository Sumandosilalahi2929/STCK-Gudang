@extends('layouts.app')
@section('title', 'Stock Opname')
@section('content')
<h1>Stock Opname</h1>
<p class="sub">Hitung barang di rak, lalu isi hasilnya. Sistem otomatis membuat penyesuaian sebesar selisihnya. Baris yang dikosongkan tidak diproses.</p>

@if (session('opname_result'))
    @php $res = session('opname_result'); @endphp
    <div class="card" style="margin-bottom:16px;">
        <h2 style="margin-top:0">Hasil Opname</h2>
        @if (count($res['adjusted']) === 0) <p>Tidak ada selisih yang perlu disesuaikan.</p>
        @else
        <div class="table-wrap"><table>
            <thead><tr><th>Barang</th><th class="num">Di sistem</th><th class="num">Hasil hitung</th><th class="num">Penyesuaian</th></tr></thead>
            <tbody>@foreach ($res['adjusted'] as $a)
                <tr><td>{{ $a['label'] }}</td><td class="num">{{ number_format($a['system'], 0, ',', '.') }}</td><td class="num">{{ number_format($a['physical'], 0, ',', '.') }}</td>
                    <td class="num"><span class="{{ $a['diff'] > 0 ? 'plus' : 'minus' }}">{{ $a['diff'] > 0 ? '+' : '−' }}{{ number_format(abs($a['diff']), 0, ',', '.') }} {{ $a['unit'] }}</span></td></tr>
            @endforeach</tbody>
        </table></div>
        @endif
        <p class="muted">{{ $res['same'] }} barang sudah sesuai (tidak ada penyesuaian).@if ($res['duplicate'] > 0) {{ $res['duplicate'] }} baris sudah tersimpan sebelumnya dan tidak dicatat dua kali.@endif</p>
    </div>
@endif

<form method="post" action="{{ route('opname.store') }}" data-once>
    @csrf
    <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', (string) \Illuminate\Support\Str::uuid()) }}">
    <div class="table-wrap">
    <table>
        <thead><tr><th>Kode</th><th>Nama Barang</th><th class="num">Saldo di sistem</th><th style="width:170px">Hasil hitung fisik</th></tr></thead>
        <tbody>
        @foreach ($items as $item)
            <tr>
                <td><span class="code">{{ $item->code }}</span></td>
                <td>{{ $item->name }}</td>
                <td class="num">{{ number_format($item->balance, 0, ',', '.') }} {{ $item->unit }}</td>
                <td><input type="number" name="counts[{{ $item->id }}]" min="0" step="1" inputmode="numeric" value="{{ old('counts.'.$item->id) }}" placeholder="kosongkan jika tidak dihitung"></td>
            </tr>
        @endforeach
        </tbody>
    </table>
    </div>
    <label for="note" style="margin-top:22px">Catatan opname <span class="hint">(opsional)</span></label>
    <input type="text" id="note" name="note" maxlength="300" value="{{ old('note') }}" placeholder="Contoh: Opname akhir bulan Desember">
    <div class="form-actions" style="border:0;padding-top:0"><button type="submit" class="btn">@include('partials.icon', ['n' => 'check-list']) Simpan Hasil Opname</button></div>
</form>
@endsection
