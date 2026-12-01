@extends('layouts.app')

@section('title', 'Beranda - Yunas Studio')

@section('content')
<h2>Ringkasan Studio Bulan {{ $stats['current_month'] }}</h2>
<div class="grid" style="margin-bottom:18px;">
    <div class="card" style="margin-bottom:0;">
        <div style="color:var(--muted);font-size:12px;">Total Pemasukan Bulan Ini</div>
        <strong style="font-size:20px;color:#86efac;">+ Rp {{ number_format($stats['cash_summary']['total_revenue'], 0, ',', '.') }}</strong>
    </div>
    <div class="card" style="margin-bottom:0;">
        <div style="color:var(--muted);font-size:12px;">Total Pengeluaran Bulan Ini</div>
        <strong style="font-size:20px;color:#fca5a5;">- Rp {{ number_format($stats['cash_summary']['total_cash_expense'], 0, ',', '.') }}</strong>
    </div>
    <div class="card" style="margin-bottom:0;">
        <div style="color:var(--muted);font-size:12px;">Keuntungan Bersih (Siap Bagi Hasil)</div>
        <strong style="font-size:20px;color:var(--accent);">Rp {{ number_format($stats['cash_summary']['cash_profit'], 0, ',', '.') }}</strong>
    </div>
    <div class="card" style="margin-bottom:0;">
        <div style="color:var(--muted);font-size:12px;">Total Uang Studio Saat Ini</div>
        <strong style="font-size:20px;">Rp {{ number_format($stats['wallets']['total_money'], 0, ',', '.') }}</strong>
        <div style="font-size:12px;color:var(--muted);">
            Tunai: Rp {{ number_format($stats['wallets']['cash_balance'], 0, ',', '.') }} |
            Bank/QRIS: Rp {{ number_format($stats['wallets']['bank_balance'], 0, ',', '.') }}
        </div>
    </div>
</div>

<div class="grid" style="margin-bottom:18px;">
    <div class="card" style="margin-bottom:0;">
        <div style="color:var(--muted);font-size:12px;">Aktivitas Operasional</div>
        <div>Total Pesanan: <strong>{{ $stats['sales_count'] }}</strong> | Pelanggan: <strong>{{ $stats['customers_count'] }}</strong></div>
        <div>Nota Pengeluaran: <strong>{{ $stats['expenses_count'] }}</strong> | Catatan Kas: <strong>{{ $stats['cashbook_count'] }}</strong></div>
    </div>
    <div class="card" style="margin-bottom:0;">
        <div style="color:var(--muted);font-size:12px;">Menunggu Tindakan</div>
        <div>Pengajuan Peralatan Pending: <strong>{{ $stats['assets_pending'] }}</strong></div>
        <div>Draft Gaji Belum Dibayar: <strong>{{ $stats['payrolls_draft'] }}</strong> | Titipan DP: <strong>Rp {{ number_format($stats['wallets']['dp_held'], 0, ',', '.') }}</strong></div>
    </div>
</div>

<div class="card">
    <h3 style="margin-top:0;">Riwayat Aktivitas Penting Terbaru</h3>
    <table>
        <thead><tr><th>Waktu</th><th>Oleh</th><th>Aktivitas</th><th>Catatan</th></tr></thead>
        <tbody>
        @forelse($recentAudits as $log)
            <tr>
                <td>{{ $log->created_at }}</td>
                <td>{{ $log->user?->name ?? 'Sistem' }}</td>
                <td><span class="badge">{{ $log->action }}</span></td>
                <td>{{ $log->reason ?? '-' }}</td>
            </tr>
        @empty
            <tr><td colspan="4" style="color:var(--muted);">Belum ada aktivitas tercatat.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
