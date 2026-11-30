@extends('layouts.app')
@section('title', 'Buku Besar (General Ledger) - Yunas Studio')

@section('content')
<style>
    .num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
    .badge-ok { background: rgba(34, 197, 94, .2); color: #86efac; }
    .badge-warn { background: rgba(245, 158, 11, .2); color: #fde68a; }
    .badge-err { background: rgba(239, 68, 68, .2); color: #fca5a5; }
    .btn-sm { padding: 4px 10px; font-size: 12px; }
    .btn-ghost { background: transparent; border: 1px solid var(--border); color: var(--text); }
    .btn-ghost:hover { border-color: var(--accent); color: var(--accent); }
    .active-coa-row { background: rgba(56, 189, 248, .12); }
</style>

@php
    $typeLabels = [
        'aset' => 'Aset',
        'kwj' => 'Kewajiban',
        'eku' => 'Ekuitas',
        'pnd' => 'Pendapatan',
        'bbn' => 'Beban',
    ];
@endphp

<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:14px;">
    <div>
        <h2 style="margin:0;">Buku Besar (General Ledger)</h2>
        <div style="font-size:13px;color:var(--muted);">
            Periode: <strong>{{ $startDate }}</strong> s.d. <strong>{{ $endDate }}</strong> |
            Akun Riil: kumulatif · Akun Nominal (`4-xxx`, `5-xxx`, `3-201/3-202`): reset tiap awal tahun buku (YTD)
        </div>
    </div>
    <div class="no-print" style="display:flex;gap:8px;flex-wrap:wrap;">
        <a class="btn btn-ghost" href="{{ route('reports.index', ['start_date' => $startDate, 'end_date' => $endDate]) }}">Laba Rugi & Neraca</a>
        <button type="button" class="btn-ghost" onclick="window.print()">Cetak / PDF</button>
        @if(auth('web')->user()->hasRole(['keuangan']))
            <a class="btn btn-warn" href="{{ route('ledger.export', [
                'start_date' => $startDate,
                'end_date' => $endDate,
                'coa_id' => $selectedAccount?->id,
                'account_type' => $accountType,
            ]) }}">Export CSV / Excel</a>
        @endif
    </div>
</div>

{{-- Filter Bar --}}
<div class="card no-print">
    <form method="GET" action="{{ route('ledger.index') }}" class="row">
        <div class="col" style="max-width:155px;">
            <label style="font-size:12px;color:var(--muted);">Pilih Bulan</label>
            <input type="month" name="period_month" value="{{ $periodMonth }}" onchange="this.form.mode.value='month'; this.form.submit();">
            <input type="hidden" name="mode" value="range">
        </div>
        <div class="col" style="max-width:155px;">
            <label style="font-size:12px;color:var(--muted);">Tanggal Mulai</label>
            <input type="date" name="start_date" value="{{ $startDate }}">
        </div>
        <div class="col" style="max-width:155px;">
            <label style="font-size:12px;color:var(--muted);">Tanggal Akhir</label>
            <input type="date" name="end_date" value="{{ $endDate }}">
        </div>
        <div class="col">
            <label style="font-size:12px;color:var(--muted);">Akun COA (Detail Mutasi)</label>
            <select name="coa_id">
                <option value="">-- Ringkasan Semua Akun (17 COA) --</option>
                @foreach($accounts as $acc)
                    <option value="{{ $acc->id }}" @selected($selectedAccount?->id === $acc->id)>
                        {{ $acc->account_code }} - {{ $acc->account_name }} ({{ $acc->normal_balance }})
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col" style="max-width:155px;">
            <label style="font-size:12px;color:var(--muted);">Kelompok Akun</label>
            <select name="account_type">
                <option value="">Semua Kelompok</option>
                @foreach($typeLabels as $key => $label)
                    <option value="{{ $key }}" @selected($accountType === $key)>{{ $label }} ({{ $key }})</option>
                @endforeach
            </select>
        </div>
        <div style="display:flex;align-items:center;gap:6px;padding-bottom:6px;">
            <input type="checkbox" id="only_active" name="only_active" value="1" @checked($onlyActive) style="width:auto;margin:0;">
            <label for="only_active" style="font-size:12.5px;white-space:nowrap;">Hanya akun aktif</label>
        </div>
        <div>
            <button type="submit">Tampilkan</button>
            <a class="btn btn-ghost" href="{{ route('ledger.index') }}">Reset</a>
        </div>
    </form>
</div>

{{-- Kartu Ringkasan Trial Balance --}}
<div class="grid" style="margin-bottom:18px;">
    <div class="card" style="margin-bottom:0;">
        <div style="font-size:12px;color:var(--muted);">Total Mutasi Debit ({{ $startDate }} s.d. {{ $endDate }})</div>
        <strong style="font-size:18px;">Rp {{ number_format($summary['totals']['period_debit'], 0, ',', '.') }}</strong>
    </div>
    <div class="card" style="margin-bottom:0;">
        <div style="font-size:12px;color:var(--muted);">Total Mutasi Kredit ({{ $startDate }} s.d. {{ $endDate }})</div>
        <strong style="font-size:18px;">Rp {{ number_format($summary['totals']['period_credit'], 0, ',', '.') }}</strong>
    </div>
    <div class="card" style="margin-bottom:0;">
        <div style="font-size:12px;color:var(--muted);">Total Saldo Akhir (Debit / Kredit)</div>
        <strong style="font-size:15px;">D: Rp {{ number_format($summary['totals']['closing_debit'], 0, ',', '.') }}</strong><br>
        <strong style="font-size:15px;">K: Rp {{ number_format($summary['totals']['closing_credit'], 0, ',', '.') }}</strong>
    </div>
    <div class="card" style="margin-bottom:0;">
        <div style="font-size:12px;color:var(--muted);">Status Keseimbangan Neraca Saldo</div>
        @if($accountType)
            <span class="badge badge-warn" style="margin-top:6px;">Filter Kelompok: {{ $typeLabels[$accountType] ?? $accountType }}</span>
        @elseif($summary['totals']['is_balanced'])
            <span class="badge badge-ok" style="margin-top:6px;font-size:13px;">SEIMBANG (D = K)</span>
        @else
            <span class="badge badge-err" style="margin-top:6px;font-size:13px;">TIDAK SEIMBANG</span>
        @endif
    </div>
</div>

{{-- Detail Buku Besar Akun Terpilih --}}
@if($accountLedger !== null)
<div class="card" style="border-color:var(--accent);">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:12px;">
        <div>
            <h3 style="margin:0;">
                Buku Besar: <code>{{ $accountLedger['account']->account_code }}</code> — {{ $accountLedger['account']->account_name }}
                <span class="badge">{{ $accountLedger['is_nominal'] ? 'Nominal (YTD)' : 'Riil (Kumulatif)' }}</span>
            </h3>
            <div style="font-size:12.5px;color:var(--muted);">
                Kelompok: <strong>{{ $typeLabels[$accountLedger['account']->account_type] ?? $accountLedger['account']->account_type }}</strong> |
                Saldo Normal: <strong>{{ $accountLedger['account']->normal_balance === 'D' ? 'Debit (D)' : 'Kredit (K)' }}</strong>
                @if($accountLedger['account']->usage_note)
                    | {{ $accountLedger['account']->usage_note }}
                @endif
            </div>
        </div>
        <div class="no-print">
            <a class="btn btn-sm btn-ghost" href="{{ route('ledger.index', ['start_date' => $startDate, 'end_date' => $endDate, 'account_type' => $accountType, 'only_active' => $onlyActive ? 1 : null]) }}">Tutup Detail Akun</a>
        </div>
    </div>

    <div style="overflow-x:auto;">
        <table>
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Kode Jurnal</th>
                    <th>Ref / Sub-Ledger</th>
                    <th>Keterangan</th>
                    <th class="num">Debit</th>
                    <th class="num">Kredit</th>
                    <th class="num">Saldo Berjalan</th>
                </tr>
            </thead>
            <tbody>
                <tr style="background:rgba(148, 163, 184, .08);">
                    <td>{{ $startDate }}</td>
                    <td>-</td>
                    <td><span class="badge">opening</span></td>
                    <td><strong>Saldo Awal ({{ $accountLedger['is_nominal'] ? 'YTD s.d. sebelum ' : 'kumulatif sebelum ' }}{{ $startDate }})</strong></td>
                    <td class="num">-</td>
                    <td class="num">-</td>
                    <td class="num">
                        <strong>Rp {{ number_format(abs($accountLedger['opening_balance']), 0, ',', '.') }}</strong>
                        <span class="badge">{{ $accountLedger['opening_side'] }}</span>
                    </td>
                </tr>
                @forelse($accountLedger['entries'] as $entry)
                    @php
                        $drillUrl = null;
                        if (!empty($entry['transaction_code'])) {
                            if (str_starts_with($entry['transaction_code'], 'EXP-')) {
                                $drillUrl = route('expenses.index', ['q' => $entry['transaction_code']]);
                            } elseif (str_starts_with($entry['transaction_code'], 'ORD-')) {
                                $drillUrl = route('sales.index');
                            } elseif (str_starts_with($entry['transaction_code'], 'AST-')) {
                                $drillUrl = route('assets.index');
                            } elseif (str_starts_with($entry['transaction_code'], 'BAP-')) {
                                $drillUrl = route('profit-sharing.index');
                            } elseif (str_starts_with($entry['transaction_code'], 'PAY-')) {
                                $drillUrl = route('payrolls.index');
                            }
                        }
                    @endphp
                    <tr>
                        <td style="white-space:nowrap;">{{ $entry['journal_date'] }}</td>
                        <td>
                            <a href="{{ route('journals.index', ['q' => $entry['journal_code']]) }}"><strong>{{ $entry['journal_code'] }}</strong></a>
                            @if($entry['reversed_journal_id'])
                                <br><span class="badge badge-warn">Pembalik #{{ $entry['reversed_journal_id'] }}</span>
                            @endif
                        </td>
                        <td>
                            <span class="badge">{{ $entry['reference_type'] }}</span>
                            @if($entry['transaction_code'])
                                <br>
                                @if($drillUrl)
                                    <a href="{{ $drillUrl }}" style="font-size:12px;">{{ $entry['transaction_code'] }} &nearr;</a>
                                @else
                                    <small style="color:var(--muted);">{{ $entry['transaction_code'] }}</small>
                                @endif
                            @endif
                        </td>
                        <td>
                            {{ $entry['description'] ?? '-' }}
                            @if($entry['pic_name'])
                                <br><small style="color:var(--muted);">PIC: {{ $entry['pic_name'] }}</small>
                            @endif
                        </td>
                        <td class="num">{{ $entry['debit'] > 0 ? 'Rp '.number_format($entry['debit'], 0, ',', '.') : '-' }}</td>
                        <td class="num">{{ $entry['credit'] > 0 ? 'Rp '.number_format($entry['credit'], 0, ',', '.') : '-' }}</td>
                        <td class="num">
                            <strong>Rp {{ number_format(abs($entry['running_balance']), 0, ',', '.') }}</strong>
                            <span class="badge">{{ $entry['balance_side'] }}</span>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" style="color:var(--muted);text-align:center;">Tidak ada mutasi jurnal pada periode ini.</td></tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr style="background:#0b1220;font-weight:700;">
                    <td colspan="4" style="text-align:right;">Total Mutasi & Saldo Akhir ({{ $accountLedger['account']->account_code }})</td>
                    <td class="num">Rp {{ number_format($accountLedger['period_debit'], 0, ',', '.') }}</td>
                    <td class="num">Rp {{ number_format($accountLedger['period_credit'], 0, ',', '.') }}</td>
                    <td class="num">
                        Rp {{ number_format(abs($accountLedger['closing_balance']), 0, ',', '.') }}
                        <span class="badge badge-ok">{{ $accountLedger['closing_side'] }}</span>
                    </td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>
@endif

{{-- Ringkasan Buku Besar 17 Akun COA (Neraca Saldo) --}}
<div class="card">
    <h3 style="margin-top:0;">Ringkasan Buku Besar per Akun COA (Neraca Saldo)</h3>
    <div style="overflow-x:auto;">
        <table>
            <thead>
                <tr>
                    <th>Kode COA</th>
                    <th>Nama Akun</th>
                    <th>Sifat / Kelompok</th>
                    <th>Normal</th>
                    <th class="num">Saldo Awal</th>
                    <th class="num">Mutasi Debit</th>
                    <th class="num">Mutasi Kredit</th>
                    <th class="num">Saldo Akhir (D)</th>
                    <th class="num">Saldo Akhir (K)</th>
                    <th class="no-print" style="text-align:center;">Detail</th>
                </tr>
            </thead>
            <tbody>
            @foreach($summary['rows'] as $row)
                @php $acc = $row['account']; @endphp
                <tr class="{{ $selectedAccount?->id === $acc->id ? 'active-coa-row' : '' }}">
                    <td><code>{{ $acc->account_code }}</code></td>
                    <td>
                        <strong>{{ $acc->account_name }}</strong>
                        @if($acc->account_code === '5-105')
                            <span class="badge badge-warn">Non-Kas</span>
                        @endif
                    </td>
                    <td>
                        {{ $typeLabels[$acc->account_type] ?? $acc->account_type }}
                        <br><small style="color:var(--muted);">{{ $row['is_nominal'] ? 'Nominal (YTD)' : 'Riil' }}</small>
                    </td>
                    <td><span class="badge">{{ $acc->normal_balance }}</span></td>
                    <td class="num">
                        Rp {{ number_format(abs($row['opening_balance']), 0, ',', '.') }}
                        @if($row['opening_balance'] < 0)
                            <small style="color:var(--warn);">({{ $acc->normal_balance === 'D' ? 'K' : 'D' }})</small>
                        @endif
                    </td>
                    <td class="num">Rp {{ number_format($row['period_debit'], 0, ',', '.') }}</td>
                    <td class="num">Rp {{ number_format($row['period_credit'], 0, ',', '.') }}</td>
                    <td class="num">{{ $row['closing_debit'] > 0 ? 'Rp '.number_format($row['closing_debit'], 0, ',', '.') : '-' }}</td>
                    <td class="num">{{ $row['closing_credit'] > 0 ? 'Rp '.number_format($row['closing_credit'], 0, ',', '.') : '-' }}</td>
                    <td class="no-print" style="text-align:center;">
                        <a class="btn btn-sm {{ $selectedAccount?->id === $acc->id ? 'btn-ok' : 'btn-ghost' }}" href="{{ route('ledger.index', [
                            'start_date' => $startDate,
                            'end_date' => $endDate,
                            'coa_id' => $acc->id,
                            'account_type' => $accountType,
                            'only_active' => $onlyActive ? 1 : null,
                        ]) }}">
                            Mutasi ({{ $row['entry_count'] }})
                        </a>
                    </td>
                </tr>
            @endforeach
            @if($accountType === null && abs($summary['prior_retained_earnings']) > 0)
                <tr style="background:rgba(148,163,184,.08);">
                    <td><code>RE-PREV</code></td>
                    <td><strong>Laba Ditahan Tahun Buku Sebelumnya</strong></td>
                    <td>Ekuitas (Otomatis)</td>
                    <td><span class="badge">K</span></td>
                    <td class="num">Rp {{ number_format(abs($summary['prior_retained_earnings']), 0, ',', '.') }}</td>
                    <td class="num">-</td>
                    <td class="num">-</td>
                    <td class="num">{{ $summary['prior_retained_earnings'] < 0 ? 'Rp '.number_format(abs($summary['prior_retained_earnings']), 0, ',', '.') : '-' }}</td>
                    <td class="num">{{ $summary['prior_retained_earnings'] > 0 ? 'Rp '.number_format($summary['prior_retained_earnings'], 0, ',', '.') : '-' }}</td>
                    <td class="no-print" style="text-align:center;">-</td>
                </tr>
            @endif
            </tbody>
            <tfoot>
                <tr style="background:#0b1220;font-weight:700;">
                    <td colspan="5" style="text-align:right;">TOTAL</td>
                    <td class="num">Rp {{ number_format($summary['totals']['period_debit'], 0, ',', '.') }}</td>
                    <td class="num">Rp {{ number_format($summary['totals']['period_credit'], 0, ',', '.') }}</td>
                    <td class="num">Rp {{ number_format($summary['totals']['closing_debit'], 0, ',', '.') }}</td>
                    <td class="num">Rp {{ number_format($summary['totals']['closing_credit'], 0, ',', '.') }}</td>
                    <td class="no-print"></td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>
@endsection
