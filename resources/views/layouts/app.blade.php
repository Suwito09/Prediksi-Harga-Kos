<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title', 'Prediksi Harga Kos')</title>
<style>
:root{--primary:#0F766E;--primary-hover:#0B5E57;--accent:#D97706;--ink:#17201E;--muted:#55645F;--canvas:#F5F8F7;--surface:#FFFFFF;--border:#C9D4D0;--info:#174F8C;--warning:#8A4A00;--danger:#A52828;--success:#0F766E}
*{box-sizing:border-box}
body{margin:0;font-family:Inter,Arial,sans-serif;font-size:16px;line-height:1.5;color:var(--ink);background:var(--canvas)}
a{color:var(--primary)}
h1{font-size:30px;line-height:1.2;margin:0 0 16px}h2{font-size:22px;margin:0 0 12px}h3{font-size:18px;margin:0 0 8px}
@media(max-width:767px){h1{font-size:24px}}
.container{max-width:1180px;margin:0 auto;padding:16px 24px}
header.site{background:var(--surface);border-bottom:1px solid var(--border);position:sticky;top:0;z-index:20}
.header-in{max-width:1180px;margin:0 auto;padding:8px 24px;display:flex;gap:16px;align-items:center;flex-wrap:wrap}
.brand{font-weight:700;font-size:20px;color:var(--primary);text-decoration:none;white-space:nowrap}
nav.main{display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin-left:auto}
nav.main a,.btn{display:inline-flex;align-items:center;justify-content:center;min-height:44px;min-width:44px;padding:10px 14px;border-radius:6px;text-decoration:none;font-size:15px;cursor:pointer;border:1px solid transparent;background:none;color:var(--ink)}
.btn-primary{background:var(--primary);color:#fff}.btn-primary:hover{background:var(--primary-hover)}
.btn-secondary{background:var(--surface);border-color:var(--border);color:var(--ink)}
.btn-danger{background:var(--danger);color:#fff}
.btn-sm{min-height:36px;padding:6px 10px;font-size:14px}
input,select,textarea{font-family:inherit;font-size:16px;padding:10px 12px;border:1px solid var(--border);border-radius:6px;min-height:44px;background:var(--surface);color:var(--ink);width:100%}
input[type=checkbox]{width:auto;min-height:0}
label{display:block;font-weight:600;margin:12px 0 4px}
.check{display:flex;gap:8px;align-items:center;font-weight:400;margin:6px 0}
.checks{display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:4px 16px}
.card{background:var(--surface);border:1px solid var(--border);border-radius:8px;padding:16px}
.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:16px}
.price{font-weight:700;font-variant-numeric:tabular-nums}
.muted{color:var(--muted);font-size:14px}
.badge{display:inline-flex;align-items:center;padding:4px 10px;border-radius:20px;font-size:13px;font-weight:700;border:1px solid var(--border)}
.b-success{color:var(--success);border-color:var(--success);background:#E6F4F1}
.b-warning{color:var(--warning);border-color:var(--warning);background:#FFF4E0}
.b-danger{color:var(--danger);border-color:var(--danger);background:#FDECEC}
.b-info{color:var(--info);border-color:var(--info);background:#E8F0FA}
.b-muted{color:var(--muted)}
.alert{padding:12px 16px;border-radius:6px;margin:12px 0;border:1px solid var(--border);background:var(--surface)}
.alert-success{color:var(--primary);border-color:var(--primary)}
.alert-error{color:var(--danger);border-color:var(--danger)}
table{width:100%;border-collapse:collapse;background:var(--surface)}
th,td{padding:10px 12px;text-align:left;border-bottom:1px solid var(--border);vertical-align:top}
th{font-weight:700}
.table-wrap{overflow-x:auto}
.num{font-variant-numeric:tabular-nums;text-align:right}
.error-text{color:var(--danger);font-size:14px;margin-top:4px}
.kpi{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:16px;margin-bottom:16px}
.kpi .v{font-size:24px;font-weight:700;font-variant-numeric:tabular-nums}
.form-row{display:grid;grid-template-columns:1fr 1fr;gap:0 16px}
@media(max-width:767px){.form-row{grid-template-columns:1fr}}
.filters{display:flex;gap:12px;flex-wrap:wrap;align-items:end}
.filters>div{min-width:160px;flex:1}
.notice{background:#FFF7E6;border:1px solid #E8C87A;border-radius:8px;padding:12px 16px;margin:12px 0;font-size:14px}
footer{margin-top:32px;padding:24px;text-align:center;color:var(--muted);font-size:14px;border-top:1px solid var(--border)}
:focus-visible{outline:3px solid var(--info);outline-offset:2px}
</style>
</head>
<body>
<header class="site"><div class="header-in">
<a class="brand" href="/">🏠 Prediksi Harga Kos</a>
<nav class="main">
<a href="/">Beranda</a>
<a href="{{ route('prediksi.form') }}">Prediksi Harga</a>
@auth
<a href="{{ route('favorit.index') }}">Favorit</a>
<a href="{{ route('prediksi.history') }}">Riwayat Prediksi</a>
@if(auth()->user()->isPemilik())<a href="{{ route('kos.manage') }}">Kelola Kos</a>@endif
@if(auth()->user()->isAdmin())<a href="{{ route('admin.dashboard') }}">Admin</a>@endif
<span class="muted">{{ auth()->user()->name }} ({{ auth()->user()->role }})</span>
<form method="POST" action="{{ route('logout') }}" style="display:inline">@csrf<button class="btn btn-secondary btn-sm" type="submit">Keluar</button></form>
@else
<a href="{{ route('login') }}">Masuk</a>
<a href="{{ route('register') }}" class="btn btn-primary btn-sm">Daftar</a>
@endauth
</nav>
</div></header>
<main class="container">
@if(session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
@if($errors->any())<div class="alert alert-error"><strong>Periksa lagi isian Anda:</strong><ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
@yield('content')
</main>
<footer>
Prediksi Harga Kos — model regresi linear dari <strong>178 listing asli Mamikos Surabaya (29 Nov 2026)</strong>, 40 di antaranya dengan ukuran dari halaman detail. Estimasi kasar dari sampel kecil, bukan harga pasar pasti.
<br>Portfolio Suwito — Web Developer Laravel &amp; ML Enthusiast, Surabaya.
</footer>
</body>
</html>
