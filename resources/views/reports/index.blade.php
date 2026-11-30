@extends('layouts.app')
@section('title', 'Laporan Keuangan (Laba Rugi & Neraca) - Yunas Studio')

@section('content')
<style>
    .num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
    .badge-ok { background: rgba(34, 197, 94, .2); color: #86efac; }
    .badge-err { background: rgba(239, 68, 68, .2); color: #fca5a5; }
    .badge-warn { background: rgba(245, 158, 11, .2); color: #fde68a; }
    .btn-ghost { background: transparent; border: 1px solid var(--border); color: var(--text); }
    .section-row td { background: rgba(56, 189, 248, .08); font-weight: 700; color: var(--accent); }
    .subtotal-row td { background: #0b1220; font-weight: 700; }
</style>

<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:14px;">
    <div>
        <h2 style="margin:0;">Laporan Keuangan Standar (SAK EMKM)</h2>
        <div style="font-size:13px;color:var(--muted);">
            Laba Rugi periode <strong>{{ $startDate }} s.d. {{ $endDate }}</strong> & Neraca per tanggal <strong>{{ $endDate }}</strong>
        </div>
    </div>
    <div class="no-print" style="display:flex;gap:8px;">
        <a class="btn btn-ghost" href="{{ route('ledger.index', ['start_date' => $startDate, 'end_date' => $endDate]) }}">&larr; Kembali ke Buku Besar</a>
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
            <label style="font-size:12px;color:var(--muted);">Tanggal Mulai</label>
            <input type="date" name="start_date" value="{{ $startDate }}">
        </div>
        <div class="col" style="max-width:165px;">
            <label style="font-size:12px;color:var(--muted);">Tanggal Akhir (Per Tanggal Neraca)</label>
            <input type="date" name="end_date" value="{{ $endDate }}">
        </div>
        <div><button type="submit">Tampilkan</button></div>
    </form>
</div>

{{-- 1. Laporan Laba Rugi --}}
<div class="card">
    <h3 style="margin-top:0;">1. Laporan Laba Rugi (Income Statement) — {{ $startDate }} s.d. {{ $endDate }}</h3>
    <table>
        <thead><tr><th>Kode</th><th>Pos Pendapatan / Beban</th><th class="num">Nominal</th></tr></thead>
        <tbody>
            <tr class="section-row"><td colspan="3">PENDAPATAN USAHA (4-xxx)</td></tr>
            @foreach($incomeStatement['revenues'] as $item)
                <tr>
                    <td><code>{{ $item['account']->account_code }}</code></td>
                    <td>{{ $item['account']->account_name }}</td>
                    <td class="num">Rp {{ number_format($item['amount'], 0, ',', '.') }}</td>
                </tr>
            @endforeach
            <tr class="subtotal-row">
                <td colspan="2">Total Pendapatan</td>
                <td class="num">Rp {{ number_format($incomeStatement['total_revenue'], 0, ',', '.') }}</td>
            </tr>

            <tr class="section-row"><td colspan="3">BEBAN KAS OPERASIONAL & SDM (5-101 s.d. 5-104)</td></tr>
            @foreach($incomeStatement['cash_expenses'] as $item)
                <tr>
                    <td><code>{{ $item['account']->account_code }}</code></td>
                    <td>{{ $item['account']->account_name }}</td>
                    <td class="num">Rp {{ number_format($item['amount'], 0, ',', '.') }}</td>
                </tr>
            @endforeach
            <tr class="subtotal-row">
                <td colspan="2">Total Beban Kas</td>
                <td class="num">(Rp {{ number_format($incomeStatement['total_cash_expense'], 0, ',', '.') }})</td>
            </tr>
            <tr class="subtotal-row" style="color:#86efac;">
                <td colspan="2">LABA KAS (Dasar Perhitungan Bagi Hasil 20:80 & Bonus A)</td>
                <td class="num">Rp {{ number_format($incomeStatement['cash_profit'], 0, ',', '.') }}</td>
            </tr>

            <tr class="section-row"><td colspan="3">BEBAN NON-KAS (5-105)</td></tr>
            @foreach($incomeStatement['non_cash_expenses'] as $item)
                <tr>
                    <td><code>{{ $item['account']->account_code }}</code></td>
                    <td>{{ $item['account']->account_name }} <span class="badge badge-warn">Non-Kas</span></td>
                    <td class="num">Rp {{ number_format($item['amount'], 0, ',', '.') }}</td>
                </tr>
            @endforeach
            <tr class="subtotal-row" style="color:var(--accent);font-size:14px;">
                <td colspan="2">LABA BERSIH AKUNTANSI (NET INCOME)</td>
                <td class="num">Rp {{ number_format($incomeStatement['net_accounting_profit'], 0, ',', '.') }}</td>
            </tr>
        </tbody>
    </table>
</div>

{{-- 2. Neraca / Laporan Posisi Keuangan --}}
<div class="card">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:10px;">
        <h3 style="margin:0;">2. Neraca / Laporan Posisi Keuangan (Balance Sheet) — Per {{ $balanceSheet['as_of_date'] }}</h3>
        @if($balanceSheet['is_balanced'])
            <span class="badge badge-ok" style="font-size:13px;">SEIMBANG (ASET = KEWAJIBAN + EKUITAS)</span>
        @else
            <span class="badge badge-err" style="font-size:13px;">TIDAK SEIMBANG</span>
        @endif
    </div>

    <div class="grid" style="grid-template-columns:repeat(auto-fit, minmax(360px, 1fr));">
        <div>
            <table>
                <thead><tr><th>Kode</th><th>ASET (1-xxx)</th><th class="num">Saldo</th></tr></thead>
                <tbody>
                    @foreach($balanceSheet['assets'] as $item)
                        <tr>
                            <td><code>{{ $item['account']->account_code }}</code></td>
                            <td>
                                {{ $item['account']->account_name }}
                                @if($item['is_contra'])<span class="badge badge-warn">Kontra-Aset</span>@endif
                            </td>
                            <td class="num">
                                @if($item['amount'] < 0)
                                    (Rp {{ number_format(abs($item['amount']), 0, ',', '.') }})
                                @else
                                    Rp {{ number_format($item['amount'], 0, ',', '.') }}
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    <tr class="subtotal-row">
                        <td colspan="2">TOTAL ASET</td>
                        <td class="num">Rp {{ number_format($balanceSheet['total_assets'], 0, ',', '.') }}</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div>
            <table>
                <thead><tr><th>Kode</th><th>KEWAJIBAN & EKUITAS (2-xxx & 3-xxx)</th><th class="num">Saldo</th></tr></thead>
                <tbody>
                    <tr class="section-row"><td colspan="3">KEWAJIBAN (2-xxx)</td></tr>
                    @foreach($balanceSheet['liabilities'] as $item)
                        <tr>
                            <td><code>{{ $item['account']->account_code }}</code></td>
                            <td>{{ $item['account']->account_name }}</td>
                            <td class="num">Rp {{ number_format($item['amount'], 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                    <tr class="subtotal-row">
                        <td colspan="2">Total Kewajiban</td>
                        <td class="num">Rp {{ number_format($balanceSheet['total_liabilities'], 0, ',', '.') }}</td>
                    </tr>

                    <tr class="section-row"><td colspan="3">EKUITAS (3-xxx + Laba Ditahan / Berjalan)</td></tr>
                    @foreach($balanceSheet['equities'] as $item)
                        <tr>
                            <td><code>{{ $item['account']->account_code }}</code></td>
                            <td>
                                {{ $item['account']->account_name }}
                                @if($item['is_distribution'])<span class="badge badge-warn">Distribusi YTD</span>@endif
                            </td>
                            <td class="num">
                                @if($item['amount'] < 0)
                                    (Rp {{ number_format(abs($item['amount']), 0, ',', '.') }})
                                @else
                                    Rp {{ number_format($item['amount'], 0, ',', '.') }}
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    <tr>
                        <td><code>RE-PREV</code></td>
                        <td>Laba Ditahan Tahun Sebelumnya (&lt; {{ $balanceSheet['fiscal_year_start'] }})</td>
                        <td class="num">Rp {{ number_format($balanceSheet['prior_retained_earnings'], 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td><code>NI-YTD</code></td>
                        <td>Laba Bersih Tahun Berjalan (YTD s.d. {{ $balanceSheet['as_of_date'] }})</td>
                        <td class="num">Rp {{ number_format($balanceSheet['current_year_earnings'], 0, ',', '.') }}</td>
                    </tr>
                    <tr class="subtotal-row">
                        <td colspan="2">Total Ekuitas</td>
                        <td class="num">Rp {{ number_format($balanceSheet['total_equity'], 0, ',', '.') }}</td>
                    </tr>
                    <tr class="subtotal-row" style="color:var(--accent);">
                        <td colspan="2">TOTAL KEWAJIBAN + EKUITAS</td>
                        <td class="num">Rp {{ number_format($balanceSheet['total_liabilities_and_equity'], 0, ',', '.') }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
