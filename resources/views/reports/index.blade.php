@extends('layouts.app')
@section('title', 'Laporan Untung & Rugi Sederhana - Yunas Studio')

@section('content')
<style>
    .num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
    .money-in { color: #86efac; }
    .money-out { color: #fca5a5; }
    .badge-ok { background: rgba(34, 197, 94, .2); color: #86efac; }
    .badge-err { background: rgba(239, 68, 68, .2); color: #fca5a5; }
    .badge-warn { background: rgba(245, 158, 11, .2); color: #fde68a; }
    .btn-ghost { background: transparent; border: 1px solid var(--border); color: var(--text); }
    .subtotal-row td { background: #0b1220; font-weight: 700; }
</style>

<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:14px;">
    <div>
        <h2 style="margin:0;">Laporan Untung & Rugi Sederhana</h2>
        <div style="font-size:13px;color:var(--muted);">
            Periode <strong>{{ $startDate }} s.d. {{ $endDate }}</strong> — Ringkasan langsung Pemasukan dikurangi Pengeluaran studio.
        </div>
    </div>
    <div class="no-print" style="display:flex;gap:8px;">
        <a class="btn btn-ghost" href="{{ route('ledger.index', ['start_date' => $startDate, 'end_date' => $endDate]) }}">&larr; Ringkasan Pos</a>
        <button type="button" onclick="window.print()">Cetak / PDF</button>
    </div>
</div>

<div class="card no-print">
    <form method="GET" action="{{ route('reports.index') }}" class="row">
        <div class="col" style="max-width:165px;">
            <label style="font-size:12px;color:var(--muted);">Pilih Bulan</label>
            <input type="month" name="period_month" value="{{ $periodMonth }}" onchange="this.form.mode.value='month'; this.form.submit();">
            <input type="hidden" name="mode" value="range">
        </div>
        <div class="col" style="max-width:165px;">
            <label style="font-size:12px;color:var(--muted);">Dari Tanggal</label>
            <input type="date" name="start_date" value="{{ $startDate }}">
        </div>
        <div class="col" style="max-width:165px;">
            <label style="font-size:12px;color:var(--muted);">Sampai Tanggal</label>
            <input type="date" name="end_date" value="{{ $endDate }}">
        </div>
        <div><button type="submit">Tampilkan</button></div>
    </form>
</div>

{{-- Highlight Utama Untung / Rugi --}}
<div class="grid" style="margin-bottom:18px;">
    <div class="card" style="margin-bottom:0;">
        <div style="font-size:12px;color:var(--muted);">Total Pemasukan</div>
        <strong style="font-size:20px;" class="money-in">+ Rp {{ number_format($report['total_income'], 0, ',', '.') }}</strong>
    </div>
    <div class="card" style="margin-bottom:0;">
        <div style="font-size:12px;color:var(--muted);">Total Pengeluaran Kas</div>
        <strong style="font-size:20px;" class="money-out">- Rp {{ number_format($report['total_expense'], 0, ',', '.') }}</strong>
    </div>
    <div class="card" style="margin-bottom:0;">
        <div style="font-size:12px;color:var(--muted);">Untung Bersih (Uang Kas)</div>
        <strong style="font-size:20px;color:{{ $report['net_cash_profit'] >= 0 ? '#86efac' : '#fca5a5' }};">
            Rp {{ number_format($report['net_cash_profit'], 0, ',', '.') }}
        </strong>
        <div>
            @if($report['net_cash_profit'] > 0)
                <span class="badge badge-ok">UNTUNG — Siap Bagi Hasil 80:20</span>
            @else
                <span class="badge badge-err">BELUM UNTUNG — Tanpa Bagi Hasil</span>
            @endif
        </div>
    </div>
    <div class="card" style="margin-bottom:0;">
        <div style="font-size:12px;color:var(--muted);">Estimasi Pembagian Untung 80:20</div>
        <div>Pemilik (80%): <strong>Rp {{ number_format($report['estimated_owner_80'], 0, ',', '.') }}</strong></div>
        <div>Manajer (20%): <strong>Rp {{ number_format($report['estimated_manager_20'], 0, ',', '.') }}</strong></div>
    </div>
</div>

{{-- Rincian Pemasukan & Pengeluaran --}}
<div class="card">
    <h3 style="margin-top:0;">1. Rincian Untung & Rugi ({{ $startDate }} s.d. {{ $endDate }})</h3>
    <table>
        <thead><tr><th>Pos Pemasukan / Pengeluaran</th><th class="num">Jumlah</th></tr></thead>
        <tbody>
            <tr style="background:rgba(34,197,94,.08);font-weight:700;"><td colspan="2">PEMASUKAN STUDIO</td></tr>
            @foreach($report['revenues'] as $item)
                <tr>
                    <td>{{ $item['label'] }}</td>
                    <td class="num money-in">Rp {{ number_format($item['amount'], 0, ',', '.') }}</td>
                </tr>
            @endforeach
            <tr class="subtotal-row">
                <td>Total Pemasukan</td>
                <td class="num money-in">Rp {{ number_format($report['total_income'], 0, ',', '.') }}</td>
            </tr>

            <tr style="background:rgba(239,68,68,.08);font-weight:700;"><td colspan="2">PENGELUARAN STUDIO</td></tr>
            @foreach($report['expenses'] as $item)
                <tr>
                    <td>{{ $item['label'] }}</td>
                    <td class="num money-out">Rp {{ number_format($item['amount'], 0, ',', '.') }}</td>
                </tr>
            @endforeach
            <tr class="subtotal-row">
                <td>Total Pengeluaran</td>
                <td class="num money-out">(Rp {{ number_format($report['total_expense'], 0, ',', '.') }})</td>
            </tr>

            <tr class="subtotal-row" style="font-size:14px;color:#86efac;">
                <td>KEUNTUNGAN BERSIH (DASAR BAGI HASIL 80:20)</td>
                <td class="num">Rp {{ number_format($report['net_cash_profit'], 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td>
                    Info Tambahan: Estimasi Penyusutan Peralatan Bulan Ini
                    <span class="badge badge-warn">Tidak mengurangi uang kas / bagi hasil</span>
                </td>
                <td class="num">Rp {{ number_format($report['non_cash_depreciation'], 0, ',', '.') }}</td>
            </tr>
        </tbody>
    </table>
</div>

{{-- Posisi Uang & Peralatan Saat Ini --}}
<div class="card">
    <h3 style="margin-top:0;">2. Posisi Uang & Harta Studio Saat Ini (per {{ $endDate }})</h3>
    <table>
        <tbody>
            <tr><td>Uang Tunai di Studio</td><td class="num"><strong>Rp {{ number_format($report['wallets']['cash_balance'], 0, ',', '.') }}</strong></td></tr>
            <tr><td>Uang di Rekening Bank / QRIS</td><td class="num"><strong>Rp {{ number_format($report['wallets']['bank_balance'], 0, ',', '.') }}</strong></td></tr>
            <tr class="subtotal-row"><td>Total Uang yang Dimiliki Studio</td><td class="num" style="color:#86efac;">Rp {{ number_format($report['wallets']['total_money'], 0, ',', '.') }}</td></tr>
            <tr><td>Titipan DP Pelanggan (Pesanan Belum Lunas)</td><td class="num" style="color:#fde68a;">Rp {{ number_format($report['wallets']['dp_held'], 0, ',', '.') }}</td></tr>
            <tr><td>Total Harga Beli Peralatan Studio</td><td class="num">Rp {{ number_format($report['asset_purchase_value'], 0, ',', '.') }}</td></tr>
            <tr><td>Total Estimasi Penyusutan Peralatan</td><td class="num">(Rp {{ number_format($report['asset_accumulated_depreciation'], 0, ',', '.') }})</td></tr>
            <tr class="subtotal-row"><td>Perkiraan Nilai Peralatan Studio Sekarang</td><td class="num">Rp {{ number_format($report['asset_current_value'], 0, ',', '.') }}</td></tr>
        </tbody>
    </table>
</div>
@endsection
