@extends('layouts.app')

@section('title', 'Yunas Studio - Sistem Manajemen Studio')

@section('content')
<div class="card" style="max-width:720px;margin:48px auto;text-align:center;">
    <h1 style="margin-top:0;">Yunas Studio Management & Accounting</h1>
    <p style="color:var(--muted);">Sistem ERP Fotografi Terintegrasi (Sales, Expense, Aset & Depresiasi, Jurnal Double-Entry, Bagi Hasil 20:80, Presensi ADMS, KPI, & Payroll).</p>
    <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap;margin-top:24px;">
        <a class="btn" href="{{ route('login') }}">Masuk Staf Internal (5 Peran SOTK)</a>
        <a class="btn btn-warn" href="{{ route('portal.login') }}">Portal Pelanggan (Pilih Foto & Add-on)</a>
    </div>
</div>
@endsection
