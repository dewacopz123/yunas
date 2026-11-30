@extends('layouts.app')
@section('title', 'Bagi Hasil 20:80 - Yunas Studio')

@section('content')
<h2>Bagi Hasil 20:80 & BAP</h2>
<div class="card">
    <form method="GET" action="{{ route('profit-sharing.index') }}" class="row">
        <div class="col"><label>Periode Bulan</label><input type="month" name="period_month" value="{{ $periodMonth }}"></div>
        <div><button type="submit">Tampilkan</button></div>
        @if(auth('web')->user()->hasRole(['keuangan']))
            <div><a class="btn btn-warn" href="{{ route('profit-sharing.export', $periodMonth) }}">Export CSV/Excel</a></div>
        @endif
    </form>
    <div style="margin-top:14px;">
        <div>Total Pendapatan (4-xxx): <strong>Rp {{ number_format($summary['total_revenue'], 0, ',', '.') }}</strong></div>
        <div>Total Beban Kas (5-101 s.d. 5-104): <strong>Rp {{ number_format($summary['total_cash_expense'], 0, ',', '.') }}</strong></div>
        <div>Depresiasi Non-Kas (5-105 - Tidak Memotong Laba Kas): <strong>Rp {{ number_format($summary['non_cash_depreciation'], 0, ',', '.') }}</strong></div>
        <div>Laba Kas: <strong>Rp {{ number_format($summary['cash_profit'], 0, ',', '.') }}</strong></div>
    </div>
    @if(auth('web')->user()->hasRole(['keuangan']))
    <form method="POST" action="{{ route('profit-sharing.calculate') }}" style="margin-top:12px;">
        @csrf
        <input type="hidden" name="period_month" value="{{ $periodMonth }}">
        <button type="submit">Hitung & Simpan Draft Bagi Hasil</button>
    </form>
    @endif
</div>

<div class="card">
    <table>
        <thead><tr><th>Periode</th><th>Laba Kas</th><th>Pemilik (80%)</th><th>Manajer (20%)</th><th>Status</th><th>Aksi</th></tr></thead>
        <tbody>
        @forelse($records as $rec)
            <tr>
                <td>{{ $rec->period_month }}</td>
                <td>Rp {{ number_format($rec->cash_profit, 0, ',', '.') }}</td>
                <td>Rp {{ number_format($rec->owner_share_80, 0, ',', '.') }}</td>
                <td>Rp {{ number_format($rec->manager_share_20, 0, ',', '.') }}</td>
                <td><span class="badge">{{ $rec->status }}</span></td>
                <td>
                    <a class="btn" href="{{ route('profit-sharing.bap', $rec) }}">Cetak BAP</a>
                    @if($rec->status === 'draft' && auth('web')->user()->hasRole(['pemilik']))
                        <form method="POST" action="{{ route('profit-sharing.finalize', $rec) }}" style="display:inline">@csrf<button class="btn-ok" type="submit">Finalisasi BAP</button></form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="6">Belum ada perhitungan bagi hasil.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
