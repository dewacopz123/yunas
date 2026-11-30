@extends('layouts.app')
@section('title', 'BAP Bagi Hasil '.$profitSharing->period_month)

@section('content')
<div class="card">
    <div class="no-print" style="margin-bottom:16px;"><button onclick="window.print()">Cetak / PDF</button></div>
    <h2>Berita Acara Pembagian Hasil (BAP) - {{ $profitSharing->period_month }}</h2>
    <p>Status: <strong>{{ $profitSharing->status }}</strong> | Tanggal BAP: {{ $profitSharing->bap_date?->toDateString() ?? '-' }} | Jurnal: {{ $profitSharing->journal?->journal_code ?? '-' }}</p>
    <table>
        <tr><th>Total Pendapatan (4-xxx)</th><td>Rp {{ number_format($profitSharing->total_revenue, 0, ',', '.') }}</td></tr>
        <tr><th>Total Beban Kas (5-101 s.d. 5-104)</th><td>Rp {{ number_format($profitSharing->total_cash_expense, 0, ',', '.') }}</td></tr>
        <tr><th>Depresiasi Non-Kas (5-105, Tidak Memotong Laba Kas)</th><td>Rp {{ number_format($summary['non_cash_depreciation'], 0, ',', '.') }}</td></tr>
        <tr><th>Laba Kas Bersih</th><td><strong>Rp {{ number_format($profitSharing->cash_profit, 0, ',', '.') }}</strong></td></tr>
        <tr><th>Bagian Pemilik (80%)</th><td><strong>Rp {{ number_format($profitSharing->owner_share_80, 0, ',', '.') }}</strong></td></tr>
        <tr><th>Bagian Manajer (20%)</th><td><strong>Rp {{ number_format($profitSharing->manager_share_20, 0, ',', '.') }}</strong></td></tr>
    </table>
    <p style="margin-top:24px;">Disetujui oleh: {{ $profitSharing->approver?->name ?? 'Menunggu Approval Pemilik' }}</p>
</div>
@endsection
