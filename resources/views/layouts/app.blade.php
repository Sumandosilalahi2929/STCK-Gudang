<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Stok Gudang') — {{ config('app.name') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg:#f2f4f8; --surface:#fff; --ink:#0f172a; --ink-2:#334155; --muted:#64748b; --line:#e2e8f0; --line-2:#eef1f6;
            --brand:#1f4fd8; --brand-d:#173ba6; --brand-soft:#e8eefd;
            --nav:#0b1b36; --nav-2:#12284b; --nav-ink:#a9b8d3; --accent:#f5b83d;
            --ok:#0f7a4b; --ok-bg:#dcf5e8; --warn:#9a5b00; --warn-bg:#fdf0cf; --bad:#b42318; --bad-bg:#fde4e1; --info:#1f4fd8; --info-bg:#e8eefd;
            --r-lg:14px; --r-md:10px; --shadow:0 1px 2px rgba(15,23,42,.05), 0 4px 14px -6px rgba(15,23,42,.08);
        }
        * { box-sizing: border-box; }
        html { -webkit-text-size-adjust:100%; }
        body { margin:0; font-family:"Plus Jakarta Sans", system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; background:var(--bg); color:var(--ink); font-size:15px; line-height:1.55; font-feature-settings:"tnum" 1; }
        a { color:var(--brand); text-decoration:none; } a:hover { text-decoration:underline; }
        .ic { width:18px; height:18px; flex:none; }
        :focus-visible { outline:2px solid var(--brand); outline-offset:2px; }

        /* ---------- Rangka aplikasi ---------- */
        .shell { display:grid; grid-template-columns:260px 1fr; min-height:100vh; }
        .side { background:var(--nav); color:var(--nav-ink); display:flex; flex-direction:column; position:sticky; top:0; height:100vh; padding:22px 14px 16px; z-index:30; }
        .brand { display:flex; align-items:center; gap:12px; padding:2px 10px 22px; color:#fff; text-decoration:none !important; }
        .brand-mark { width:38px; height:38px; border-radius:11px; background:linear-gradient(145deg,#2f64f0,#1a3fae); display:grid; place-items:center; color:#fff; box-shadow:inset 0 0 0 1px rgba(255,255,255,.18); }
        .brand-mark .ic { width:21px; height:21px; }
        .brand b { display:block; font-size:16px; font-weight:800; letter-spacing:-.01em; line-height:1.15; }
        .brand small { display:block; font-size:12px; color:var(--nav-ink); font-weight:500; }
        .nav-group { margin:14px 0 4px; padding:0 12px; font-size:12px; font-weight:600; color:#6f82a6; }
        .side nav a { display:flex; align-items:center; gap:12px; padding:10px 12px; margin:2px 0; border-radius:9px; color:var(--nav-ink); font-weight:500; font-size:14.5px; position:relative; transition:background .15s,color .15s; }
        .side nav a:hover { background:var(--nav-2); color:#fff; text-decoration:none; }
        .side nav a.active { background:var(--nav-2); color:#fff; font-weight:600; }
        .side nav a.active::before { content:""; position:absolute; left:-14px; top:9px; bottom:9px; width:4px; border-radius:0 4px 4px 0; background:var(--accent); }
        .side nav a.active .ic { color:var(--accent); }
        .side-foot { margin-top:auto; padding:14px 8px 0; border-top:1px solid rgba(255,255,255,.08); }
        .me { display:flex; align-items:center; gap:11px; }
        .avatar { width:38px; height:38px; border-radius:50%; background:#27426f; color:#fff; display:grid; place-items:center; font-weight:700; font-size:14px; flex:none; }
        .me b { display:block; color:#fff; font-size:14px; line-height:1.25; font-weight:600; }
        .me small { color:var(--nav-ink); font-size:12.5px; }
        .logout { margin-top:12px; }
        .logout button { width:100%; display:flex; align-items:center; justify-content:center; gap:8px; background:transparent; color:var(--nav-ink); border:1px solid rgba(255,255,255,.16); padding:8px 10px; border-radius:9px; cursor:pointer; font:inherit; font-size:14px; font-weight:500; }
        .logout button:hover { background:var(--nav-2); color:#fff; }

        .content { min-width:0; display:flex; flex-direction:column; }
        .topbar { height:60px; display:flex; align-items:center; gap:14px; padding:0 32px; background:rgba(255,255,255,.85); backdrop-filter:blur(8px); border-bottom:1px solid var(--line); position:sticky; top:0; z-index:20; }
        .topbar .crumb { font-weight:600; color:var(--ink-2); }
        .topbar .date { margin-left:auto; color:var(--muted); font-size:13.5px; }
        .menu-btn { display:none; background:none; border:1px solid var(--line); border-radius:9px; width:40px; height:40px; align-items:center; justify-content:center; cursor:pointer; color:var(--ink); }
        main { width:100%; max-width:1180px; margin:0 auto; padding:30px 32px 72px; }
        .scrim { display:none; }

        /* ---------- Tipografi & judul halaman ---------- */
        h1 { font-size:26px; line-height:1.2; margin:0 0 6px; font-weight:800; letter-spacing:-.02em; }
        h2 { font-size:17px; margin:28px 0 10px; font-weight:700; letter-spacing:-.01em; }
        .sub { color:var(--muted); margin:0 0 22px; max-width:68ch; }
        .page-head { display:flex; justify-content:space-between; align-items:flex-start; gap:16px; flex-wrap:wrap; margin-bottom:6px; }
        .page-head .sub { margin-bottom:20px; }
        .actions { display:flex; gap:8px; flex-wrap:wrap; }
        @media (max-width:960px){ .page-head .actions { margin-bottom:18px; } }

        /* ---------- Kartu & statistik ---------- */
        .card { background:var(--surface); border:1px solid var(--line); border-radius:var(--r-lg); padding:22px; box-shadow:var(--shadow); }
        .grid { display:grid; gap:16px; } .grid.cols3 { grid-template-columns:repeat(auto-fit, minmax(230px,1fr)); }
        .stat { display:flex; align-items:center; gap:16px; padding:18px 20px; color:inherit; transition:border-color .15s, box-shadow .15s; }
        a.stat:hover { text-decoration:none; border-color:#c7d2ea; box-shadow:0 1px 2px rgba(15,23,42,.05), 0 8px 20px -8px rgba(31,79,216,.25); }
        .stat .tile { width:48px; height:48px; border-radius:12px; display:grid; place-items:center; flex:none; background:var(--brand-soft); color:var(--brand); }
        .stat .tile .ic { width:23px; height:23px; }
        .stat.warn .tile { background:var(--warn-bg); color:var(--warn); } .stat.bad .tile { background:var(--bad-bg); color:var(--bad); }
        .stat .n { font-size:30px; font-weight:800; line-height:1.05; letter-spacing:-.02em; }
        .stat .l { color:var(--muted); font-size:13.5px; margin-top:3px; }
        .stat.has-n .n { display:block; }

        /* ---------- Notifikasi ---------- */
        .alert { display:flex; gap:12px; align-items:flex-start; padding:13px 16px; border-radius:var(--r-md); margin-bottom:18px; border:1px solid; font-size:14.5px; }
        .alert .ic { margin-top:2px; }
        .alert.success { background:#ecfaf2; color:#0b5c39; border-color:#a7e3c4; }
        .alert.info { background:var(--info-bg); color:#1a3a96; border-color:#b8c9f6; }
        .alert.error { background:#fff1ef; color:#8a1c12; border-color:#f6b8b1; }
        .alert ul { margin:4px 0 0; padding-left:18px; }

        /* ---------- Formulir ---------- */
        label { display:block; font-weight:600; margin:18px 0 6px; font-size:14px; color:var(--ink-2); }
        .hint { color:var(--muted); font-size:13px; font-weight:400; }
        input[type=text], input[type=number], input[type=date], input[type=email], input[type=password], input[type=month], select, textarea {
            width:100%; padding:10px 13px; font:inherit; font-size:15px; color:var(--ink); border:1px solid #cbd5e1; border-radius:9px; background:#fff; transition:border-color .15s, box-shadow .15s; }
        input::placeholder, textarea::placeholder { color:#94a3b8; }
        input:hover, select:hover, textarea:hover { border-color:#94a3b8; }
        input:focus, select:focus, textarea:focus { outline:0; border-color:var(--brand); box-shadow:0 0 0 4px rgba(31,79,216,.14); }
        input:disabled { background:#f1f5f9; color:var(--muted); }
        input[type=checkbox] { width:17px; height:17px; accent-color:var(--brand); }
        textarea { min-height:84px; resize:vertical; }
        .form-card { max-width:680px; }
        .form-card form > label:first-of-type, .form-card .row:first-child label { margin-top:0; }

        .btn { display:inline-flex; align-items:center; justify-content:center; gap:8px; background:var(--brand); color:#fff; border:1px solid var(--brand); padding:10px 18px; font:inherit; font-size:14.5px; border-radius:9px; cursor:pointer; font-weight:600; transition:background .15s, box-shadow .15s; box-shadow:0 1px 2px rgba(15,23,42,.12); }
        .btn:hover { background:var(--brand-d); border-color:var(--brand-d); text-decoration:none; } .btn[disabled] { opacity:.6; cursor:wait; }
        .btn.secondary { background:#fff; color:var(--ink-2); border-color:#cbd5e1; box-shadow:none; } .btn.secondary:hover { background:#f8fafc; border-color:#94a3b8; }
        .btn.danger { background:var(--bad); border-color:var(--bad); } .btn.sm { padding:6px 12px; font-size:13.5px; }
        .btn.block { width:100%; padding:12px 18px; font-size:15.5px; }
        .btn .ic { width:17px; height:17px; }
        .form-actions { display:flex; gap:10px; flex-wrap:wrap; margin-top:24px; padding-top:20px; border-top:1px solid var(--line-2); }
        .row { display:grid; gap:16px; grid-template-columns:1fr 1fr; } @media (max-width:640px){ .row { grid-template-columns:1fr; } }

        /* ---------- Tabel ---------- */
        .table-wrap { overflow-x:auto; background:var(--surface); border:1px solid var(--line); border-radius:var(--r-lg); box-shadow:var(--shadow); }
        table { width:100%; border-collapse:collapse; font-size:14.5px; }
        th, td { padding:13px 16px; text-align:left; border-bottom:1px solid var(--line-2); vertical-align:middle; }
        th { background:#f8fafc; font-size:13px; font-weight:600; color:var(--muted); white-space:nowrap; border-bottom:1px solid var(--line); }
        td.num, th.num { text-align:right; font-variant-numeric:tabular-nums; white-space:nowrap; }
        tbody tr:hover td { background:#f8faff; }
        tr:last-child td { border-bottom:0; }
        tr.low td:first-child { box-shadow:inset 3px 0 0 #e8a317; } tr.empty td:first-child { box-shadow:inset 3px 0 0 #d92d20; }
        tr.low td { background:#fffcf2; } tr.empty td { background:#fff6f5; }
        tr.low:hover td { background:#fff8e1; } tr.empty:hover td { background:#ffeeec; }
        .code { display:inline-block; font-weight:700; color:var(--brand); background:var(--brand-soft); padding:2px 9px; border-radius:7px; font-size:13.5px; letter-spacing:.01em; }
        a.code:hover { text-decoration:none; background:#d9e4fc; }
        .item-name { font-weight:600; }
        .row-link { font-weight:600; font-size:14px; white-space:nowrap; }

        .level { width:110px; height:7px; background:#e8edf5; border-radius:99px; overflow:hidden; }
        .level > i { display:block; height:100%; border-radius:99px; background:#16a36a; }
        .level.low > i { background:#e8a317; } .level.empty > i { background:#d92d20; }

        .badge { display:inline-flex; align-items:center; gap:6px; padding:3px 10px; border-radius:999px; font-size:12.5px; font-weight:600; white-space:nowrap; }
        .badge::before { content:""; width:6px; height:6px; border-radius:50%; background:currentColor; }
        .badge.in { background:var(--ok-bg); color:var(--ok); } .badge.out { background:#ffe9d6; color:#b54708; }
        .badge.correction { background:#ede9fe; color:#5b3fc4; } .badge.opname { background:#dff1fb; color:#0b6a99; }
        .badge.low { background:var(--warn-bg); color:var(--warn); } .badge.empty { background:var(--bad-bg); color:var(--bad); } .badge.okb { background:var(--ok-bg); color:var(--ok); }
        .plus { color:var(--ok); font-weight:700; } .minus { color:#c4320a; font-weight:700; }

        .toolbar { display:flex; flex-wrap:wrap; gap:14px; align-items:flex-end; margin-bottom:16px; } .toolbar > div { flex:1; min-width:150px; } .toolbar label { margin-top:0; }
        .toolbar.card { padding:16px 18px; }
        .toolbar .check { display:flex; gap:8px; align-items:center; font-weight:500; margin:0 0 10px; white-space:nowrap; }
        .muted { color:var(--muted); } .right { text-align:right; } .mt { margin-top:18px; }
        .empty-row { text-align:center; padding:44px 16px !important; color:var(--muted); }
        .summary-card { display:flex; gap:28px; align-items:center; flex-wrap:wrap; margin-bottom:18px; }
        .summary-card .n { font-size:34px; font-weight:800; letter-spacing:-.02em; line-height:1.1; } .summary-card .n small { font-size:16px; font-weight:500; color:var(--muted); }
        .summary-card .l { color:var(--muted); font-size:13.5px; }
        dl.facts { margin:0 0 6px; } dl.facts > div { display:flex; justify-content:space-between; gap:16px; padding:11px 0; border-bottom:1px solid var(--line-2); } dl.facts dt { color:var(--muted); } dl.facts dd { margin:0; text-align:right; font-weight:500; }
        .pager { margin-top:4px; }

        /* ---------- Halaman masuk ---------- */
        .auth { min-height:100vh; display:grid; grid-template-columns:minmax(0,1.05fr) minmax(0,1fr); }
        .auth-hero { background:radial-gradient(1200px 600px at 0% 0%, #17356a 0%, var(--nav) 55%); color:#fff; padding:48px 56px; display:flex; flex-direction:column; justify-content:space-between; position:relative; overflow:hidden; }
        .auth-hero::after { content:""; position:absolute; right:-120px; bottom:-120px; width:420px; height:420px; border-radius:50%; border:60px solid rgba(255,255,255,.04); }
        .auth-hero h2 { font-size:34px; line-height:1.18; margin:0 0 14px; font-weight:800; letter-spacing:-.025em; max-width:15em; }
        .auth-hero p.lead { color:#b7c5df; max-width:44ch; margin:0 0 34px; font-size:16px; }
        .points { list-style:none; margin:0; padding:0; display:grid; gap:18px; max-width:46ch; }
        .points li { display:flex; gap:14px; align-items:flex-start; }
        .points .tile { width:40px; height:40px; border-radius:11px; background:rgba(255,255,255,.09); display:grid; place-items:center; color:var(--accent); flex:none; }
        .points b { display:block; font-weight:700; } .points span { color:#9fb1d2; font-size:14px; }
        .auth-hero footer { color:#7f93b8; font-size:13px; position:relative; z-index:1; }
        .auth-hero > * { position:relative; z-index:1; }
        .auth-form { display:grid; place-items:center; padding:40px 24px; background:var(--surface); }
        .auth-box { width:100%; max-width:390px; }
        .auth-box h1 { font-size:28px; }
        .auth-box .brand { display:none; }

        /* ---------- Responsif ---------- */
        @media (max-width:960px) {
            .shell { grid-template-columns:1fr; }
            .side { position:fixed; inset:0 auto 0 0; width:272px; transform:translateX(-100%); transition:transform .22s ease; box-shadow:0 0 40px rgba(0,0,0,.35); }
            body.nav-open .side { transform:none; }
            body.nav-open .scrim { display:block; position:fixed; inset:0; background:rgba(11,27,54,.5); z-index:25; }
            .menu-btn { display:inline-flex; } .topbar { padding:0 16px; } main { padding:22px 16px 60px; }
            .auth { grid-template-columns:1fr; } .auth-hero { display:none; }
            .auth-box .brand { display:flex; color:var(--ink); padding:0 0 26px; } .auth-box .brand small { color:var(--muted); }
        }
        @media (prefers-reduced-motion:reduce) { * { transition:none !important; } }
    </style>
</head>
<body>
@auth
@php
    $u = auth()->user();
    $initials = collect(explode(' ', trim($u->name)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
@endphp
<div class="shell">
    <aside class="side" id="sidebar">
        <a class="brand" href="{{ route('dashboard') }}">
            <span class="brand-mark">@include('partials.icon', ['n' => 'box'])</span>
            <span><b>Stok Gudang</b><small>Alat Tulis Kantor</small></span>
        </a>
        <nav aria-label="Menu utama">
            <div class="nav-group">Ringkasan</div>
            <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard','items.*') ? 'active' : '' }}">@include('partials.icon', ['n' => 'layers']) Stok Barang</a>
            <div class="nav-group">Pencatatan</div>
            <a href="{{ route('transactions.in') }}" class="{{ request()->routeIs('transactions.in*') ? 'active' : '' }}">@include('partials.icon', ['n' => 'in']) Barang Masuk</a>
            <a href="{{ route('transactions.out') }}" class="{{ request()->routeIs('transactions.out*') ? 'active' : '' }}">@include('partials.icon', ['n' => 'out']) Barang Keluar</a>
            <a href="{{ route('opname') }}" class="{{ request()->routeIs('opname*') ? 'active' : '' }}">@include('partials.icon', ['n' => 'check-list']) Stock Opname</a>
            <div class="nav-group">Laporan</div>
            <a href="{{ route('transactions.index') }}" class="{{ request()->routeIs('transactions.index','transactions.correct*') ? 'active' : '' }}">@include('partials.icon', ['n' => 'history']) Riwayat</a>
            <a href="{{ route('recap') }}" class="{{ request()->routeIs('recap*') ? 'active' : '' }}">@include('partials.icon', ['n' => 'chart']) Rekap Bulanan</a>
        </nav>
        <div class="side-foot">
            <div class="me">
                <span class="avatar">{{ $initials }}</span>
                <span><b>{{ $u->name }}</b><small>{{ $u->isOwner() ? 'Pemilik' : 'Petugas gudang' }}</small></span>
            </div>
            <form class="logout" method="post" action="{{ route('logout') }}">@csrf <button type="submit">@include('partials.icon', ['n' => 'logout']) Keluar</button></form>
        </div>
    </aside>
    <div class="scrim" onclick="document.body.classList.remove('nav-open')"></div>

    <div class="content">
        <div class="topbar">
            <button type="button" class="menu-btn" aria-label="Buka menu" onclick="document.body.classList.add('nav-open')">@include('partials.icon', ['n' => 'menu'])</button>
            <span class="crumb">@yield('title', 'Stok Gudang')</span>
            <span class="date">{{ now()->translatedFormat('l, j F Y') }}</span>
        </div>
        <main>
            @include('partials.flash')
            @yield('content')
        </main>
    </div>
</div>
@else
@yield('content')
@endauth

<script>
// 1) Cegah klik ganda: tombol dinonaktifkan sesaat setelah dikirim.
//    Kalau sinyal putus dan halaman tidak berubah, tombol aktif lagi setelah 10 detik;
//    kirim ulang aman karena setiap formulir membawa kunci anti-dobel yang sama.
document.querySelectorAll('form[data-once]').forEach(function (form) {
    form.addEventListener('submit', function (e) {
        if (form.dataset.sending === '1') { e.preventDefault(); return; }
        form.dataset.sending = '1';
        var buttons = form.querySelectorAll('button[type=submit]');
        buttons.forEach(function (b) { b.dataset.label = b.textContent; b.textContent = 'Menyimpan…'; b.disabled = true; });
        setTimeout(function () {
            form.dataset.sending = '0';
            buttons.forEach(function (b) { b.textContent = b.dataset.label; b.disabled = false; });
        }, 10000);
    });
});
window.addEventListener('pageshow', function (ev) {
    if (ev.persisted) { document.querySelectorAll('form[data-once]').forEach(function (f) {
        f.dataset.sending = '0'; f.querySelectorAll('button[type=submit]').forEach(function (b) { if (b.dataset.label) b.textContent = b.dataset.label; b.disabled = false; });
    }); }
});

// 2) Kotak cari untuk daftar pilihan barang yang panjang.
document.querySelectorAll('select[data-filterable]').forEach(function (select) {
    var all = Array.from(select.options).map(function (o) { return { v: o.value, t: o.text }; });
    var box = document.createElement('input');
    box.type = 'text'; box.placeholder = 'Ketik kode atau nama barang untuk mencari…'; box.style.marginBottom = '6px';
    select.parentNode.insertBefore(box, select);
    box.addEventListener('input', function () {
        var q = box.value.toLowerCase().trim(), current = select.value;
        select.innerHTML = '';
        all.filter(function (o) { return o.v === '' || o.v === current || o.t.toLowerCase().indexOf(q) !== -1; })
           .forEach(function (o) { var opt = new Option(o.t, o.v); if (o.v === current) opt.selected = true; select.add(opt); });
    });
});
</script>
</body>
</html>
