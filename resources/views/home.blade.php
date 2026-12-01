@extends('layouts.app')

@section('title', 'Yunas Studio - Pengelolaan Studio Foto Sederhana')

@section('content')
<div class="card" style="max-width:720px;margin:48px auto;text-align:center;">
    <h1 style="margin-top:0;">Yunas Studio — Mode Pembukuan Sederhana</h1>
    <p style="color:var(--muted);">Kelola pesanan foto, pengeluaran belanja, peralatan studio, catatan uang masuk & keluar, untung/rugi bulanan, bagi hasil 80:20, absensi, kinerja tim, dan gaji pegawai dengan bahasa sehari-hari yang mudah dipahami tanpa istilah akuntansi rumit.</p>
    <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap;margin-top:24px;">
        <a class="btn" href="{{ route('login') }}">Masuk Staf Studio</a>
        <a class="btn btn-warn" href="{{ route('portal.login') }}">Portal Pelanggan (Pilih Foto & Tambahan)</a>
    </div>
</div>
@endsection
