<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Yunas Studio')</title>
    <style>
        :root { --bg: #0f172a; --card: #1e293b; --muted: #94a3b8; --text: #f8fafc; --accent: #38bdf8; --ok: #22c55e; --warn: #f59e0b; --err: #ef4444; --border: #334155; }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: system-ui, -apple-system, sans-serif; background: var(--bg); color: var(--text); line-height: 1.5; }
        a { color: var(--accent); text-decoration: none; }
        .topbar { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; padding: 12px 24px; background: #020617; border-bottom: 1px solid var(--border); }
        .nav { display: flex; flex-wrap: wrap; gap: 14px; font-size: 14px; align-items: center; }
        .container { max-width: 1200px; margin: 24px auto; padding: 0 20px; }
        .card { background: var(--card); border: 1px solid var(--border); border-radius: 10px; padding: 18px; margin-bottom: 18px; }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 14px; }
        table { width: 100%; border-collapse: collapse; font-size: 13px; }
        th, td { padding: 8px 10px; border-bottom: 1px solid var(--border); text-align: left; vertical-align: top; }
        th { color: var(--muted); font-weight: 600; }
        input, select, textarea { width: 100%; padding: 8px 10px; border-radius: 6px; border: 1px solid var(--border); background: #0f172a; color: var(--text); margin-top: 4px; }
        button, .btn { display: inline-block; padding: 8px 14px; border-radius: 6px; border: none; background: var(--accent); color: #020617; font-weight: 600; cursor: pointer; font-size: 13px; }
        .btn-danger { background: var(--err); color: #fff; }
        .btn-ok { background: var(--ok); color: #020617; }
        .btn-warn { background: var(--warn); color: #020617; }
        .badge { display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: 11px; font-weight: 700; background: #334155; }
        .alert { padding: 10px 14px; border-radius: 8px; margin-bottom: 16px; font-size: 14px; }
        .alert-ok { background: rgba(34, 197, 94, .15); border: 1px solid var(--ok); }
        .alert-err { background: rgba(239, 68, 68, .15); border: 1px solid var(--err); }
        .row { display: flex; flex-wrap: wrap; gap: 10px; align-items: end; }
        .col { flex: 1 1 180px; }
        @media print { .no-print { display: none !important; } body { background: #fff; color: #000; } .card { border: none; background: #fff; } }
    </style>
</head>
<body>
    <header class="topbar no-print">
        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
            <strong>Yunas Studio</strong>
            <span class="badge" style="background:rgba(34,197,94,.2);color:#86efac;">Mode Sederhana</span>
            @auth('web')
                <span class="badge">{{ auth('web')->user()->role?->role_name }}</span>
            @endauth
        </div>
        @auth('web')
        <nav class="nav">
            <a href="{{ route('dashboard') }}">Beranda</a>
            <a href="{{ route('sales.index') }}">Pesanan</a>
            @if(auth('web')->user()->hasRole(['pemilik', 'manajer', 'keuangan']))
                <a href="{{ route('customers.index') }}">Pelanggan</a>
                <a href="{{ route('expenses.index') }}">Pengeluaran</a>
                <a href="{{ route('journals.index') }}">Catatan Kas</a>
                <a href="{{ route('ledger.index') }}">Ringkasan Pos</a>
                <a href="{{ route('reports.index') }}">Untung & Rugi</a>
                <a href="{{ route('profit-sharing.index') }}">Bagi Hasil</a>
                <a href="{{ route('attendances.index') }}">Absensi</a>
            @endif
            <a href="{{ route('assets.index') }}">Peralatan</a>
            <a href="{{ route('kpi.index') }}">Kinerja Tim</a>
            <a href="{{ route('payrolls.index') }}">Gaji & Bonus</a>
            <form action="{{ route('logout') }}" method="POST" style="display:inline">
                @csrf
                <button type="submit" class="btn-danger" style="padding:4px 10px">Keluar</button>
            </form>
        </nav>
        @endauth
    </header>
    <main class="container">
        @if(session('success'))
            <div class="alert alert-ok">{{ session('success') }}</div>
        @endif
        @if($errors->any())
            <div class="alert alert-err">
                @foreach($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif
        @yield('content')
    </main>
</body>
</html>
