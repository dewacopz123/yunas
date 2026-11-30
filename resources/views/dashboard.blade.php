@extends('layouts.app')

@section('title', 'Dashboard - Yunas Studio')

@section('content')
<h2>Dashboard Operasional ({{ $stats['current_month'] }})</h2>
<div class="grid">
    <div class="card">
        <div style="color:var(--muted);font-size:12px;">Pendapatan Bulan Ini (4-xxx)</div>
        <strong style="font-size:20px;">Rp {{ number_format($stats['cash_summary']['total_revenue'], 0, ',', '.') }}</strong>
    </div>
    <div class="card">
        <div style="color:var(--muted);font-size:12px;">Beban Kas (5-101 s.d. 5-104)</div>
        <strong style="font-size:20px;">Rp {{ number_format($stats['cash_summary']['total_cash_expense'], 0, ',', '.') }}</strong>
    </div>
    <div class="card">
        <div style="color:var(--muted);font-size:12px;">Laba Kas (Tanpa Depresiasi Non-Kas)</div>
        <strong style="font-size:20px;">Rp {{ number_format($stats['cash_summary']['cash_profit'], 0, ',', '.') }}</strong>
    </div>
    <div class="card">
        <div style="color:var(--muted);font-size:12px;">Ringkasan Data</div>
        <div>Order: {{ $stats['sales_count'] }} | Expense: {{ $stats['expenses_count'] }}</div>
        <div>Aset Pending: {{ $stats['assets_pending'] }} | Jurnal: {{ $stats['journals_count'] }}</div>
    </div>
</div>

<div class="card">
    <h3 style="margin-top:0;">Jejak Audit Terbaru</h3>
    <table>
        <thead><tr><th>Waktu</th><th>Aktor</th><th>Aksi</th><th>Entitas</th><th>Alasan</th></tr></thead>
        <tbody>
        @forelse($recentAudits as $log)
            <tr>
                <td>{{ $log->created_at }}</td>
                <td>{{ $log->user?->name ?? 'System' }}</td>
                <td><span class="badge">{{ $log->action }}</span></td>
                <td>{{ $log->entity_type }} #{{ $log->entity_id }}</td>
                <td>{{ $log->reason ?? '-' }}</td>
            </tr>
        @empty
            <tr><td colspan="5" style="color:var(--muted);">Belum ada aktivitas audit.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
