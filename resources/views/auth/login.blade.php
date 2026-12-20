@extends('layouts.app')
@section('title', 'Masuk')
@section('content')
<div class="auth">
    <section class="auth-hero">
        <a class="brand" href="#" style="padding:0">
            <span class="brand-mark">@include('partials.icon', ['n' => 'box'])</span>
            <span><b>Stok Gudang</b><small>Alat Tulis Kantor</small></span>
        </a>
        <div>
            <h2>Stok gudang tercatat rapi, selisih lebih mudah ditelusuri.</h2>
            <p class="lead">Catat barang masuk dan keluar, hitung ulang stok, dan lihat rekap bulanan dalam satu tempat.</p>
            <ul class="points">
                <li><span class="tile">@include('partials.icon', ['n' => 'layers'])</span><div><b>Saldo selalu terkini</b><span>Setiap transaksi langsung memperbarui saldo semua barang.</span></div></li>
                <li><span class="tile">@include('partials.icon', ['n' => 'shield'])</span><div><b>Aman dari catatan ganda</b><span>Klik dua kali atau sinyal putus tidak membuat transaksi dobel.</span></div></li>
                <li><span class="tile">@include('partials.icon', ['n' => 'history'])</span><div><b>Riwayat tidak bisa dihapus</b><span>Kesalahan dikoreksi lewat catatan baru, jejaknya tetap utuh.</span></div></li>
            </ul>
        </div>
        <footer>&copy; {{ date('Y') }} {{ config('app.name') }}</footer>
    </section>

    <section class="auth-form">
        <div class="auth-box">
            <a class="brand" href="#">
                <span class="brand-mark">@include('partials.icon', ['n' => 'box'])</span>
                <span><b>Stok Gudang</b><small>Alat Tulis Kantor</small></span>
            </a>
            <h1>Masuk ke akun Anda</h1>
            <p class="sub">Gunakan email dan kata sandi yang diberikan pemilik toko.</p>
            @include('partials.flash')
            <form method="post" action="{{ route('login.attempt') }}" data-once>
                @csrf
                <label for="email" style="margin-top:0">Email</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" placeholder="nama@tokoatk.test">
                <label for="password">Kata sandi</label>
                <input type="password" id="password" name="password" required autocomplete="current-password">
                <label style="font-weight:500;display:flex;gap:9px;align-items:center;margin-top:16px;">
                    <input type="checkbox" name="remember" value="1"> Ingat saya di perangkat ini
                </label>
                <div class="mt"><button type="submit" class="btn block">Masuk</button></div>
            </form>
        </div>
    </section>
</div>
@endsection
