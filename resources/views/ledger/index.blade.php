@extends('layouts.app')
@section('title', 'Ringkasan Pos & Dompet Keuangan - Yunas Studio')

@section('content')
<style>
    .num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
    .money-in { color: #86efac; }
    .money-out { color: #fca5a5; }
    .btn-sm { padding: 4px 10px; font-size: 12px; }
    .btn-ghost { background: transparent; border: 1px solid var(--border); color: var(--text); }
    .badge-warn { background: rgba(245, 158, 11, .2); color: #fde68a; }
    .active-row { background: rgba(56, 189, 248, .12); }
</style>

<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:14px;">
    <div>
        <h2 style="margin:0;">Ringkasan Dompet &amp; Pos Keuangan</h2>
        <div style="font-size:13px;color:var(--muted);">
            Periode: <strong>{{ $startDate }}</strong> s.d. <strong>{{ $endDate }}</strong> — Pantau sisa uang di tiap dompet serta total pemasukan dan pengeluaran per kategori tanpa istilah akuntansi rumit.
        </div>
    </div>
    <div class="no-print" style="display:flex;gap:8px;flex-wrap:wrap;">
        <a class="btn btn-ghost" href="{{ route('reports.index', ['start_date' => $startDate, 'end_date' => $endDate]) }}">Laporan Untung & Rugi</a>
        <button type="button" class="btn-ghost" onclick="window.print()">Cetak / PDF</button>
        @if(auth('web')->user()->hasRole(['keuangan']))
            <a class="btn btn-warn" href="{{ route('ledger.export', [
                'start_date' => $startDate,
                'end_date' => $endDate,
                'coa_id' => $selectedAccount?->id,
            ]) }}">Export CSV / Excel</a>
        @endif
    </div>
</div>

{{-- Filter Periode & Pilih Pos --}}
<div class="card no-print">
    <form method="GET" action="{{ route('ledger.index') }}" class="row">
        <div class="col" style="max-width:160px;">
            <label style="font-size:12px;color:var(--muted);">Pilih Bulan</label>
            <input type="month" name="period_month" value="{{ $periodMonth }}" onchange="this.form.mode.value='month'; this.form.submit();">
            <input type="hidden" name="mode" value="range">
        </div>
        <div class="col" style="max-width:160px;">
            <label style="font-size:12px;color:var(--muted);">Dari Tanggal</label>
            <input type="date" name="start_date" value="{{ $startDate }}">
        </div>
        <div class="col" style="max-width:160px;">
            <label style="font-size:12px;color:var(--muted);">Sampai Tanggal</label>
            <input type="date" name="end_date" value="{{ $endDate }}">
        </div>
        <div class="col">
            <label style="font-size:12px;color:var(--muted);">Lihat Riwayat Pos / Dompet Tertentu</label>
            <select name="coa_id">
                <option value="">-- Tampilkan Semua Ringkasan --</option>
                @foreach($accounts as $acc)
                    <option value="{{ $acc->id }}" @selected($selectedAccount?->id === $acc->id)>
                        {{ $friendlyLabels[$acc->account_code] ?? $acc->account_name }}
                    </option>
                @endforeach
            </select>
        </div>
        <div>
            <button type="submit">Tampilkan</button>
            <a class="btn btn-ghost" href="{{ route('ledger.index') }}">Reset</a>
        </div>
    </form>
</div>

{{-- Ringkasan Saldo Cepat --}}
<div class="grid" style="margin-bottom:18px;">
    <div class="card" style="margin-bottom:0;">
        <div style="font-size:12px;color:var(--muted);">Uang Tunai di Studio</div>
        <strong style="font-size:18px;">Rp {{ number_format($summary['wallet_overview']['cash_balance'], 0, ',', '.') }}</strong>
    </div>
    <div class="card" style="margin-bottom:0;">
        <div style="font-size:12px;color:var(--muted);">Uang di Bank / QRIS</div>
        <strong style="font-size:18px;">Rp {{ number_format($summary['wallet_overview']['bank_balance'], 0, ',', '.') }}</strong>
    </div>
    <div class="card" style="margin-bottom:0;">
        <div style="font-size:12px;color:var(--muted);">Total Uang Studio Saat Ini</div>
        <strong style="font-size:18px;color:#86efac;">Rp {{ number_format($summary['wallet_overview']['total_money'], 0, ',', '.') }}</strong>
    </div>
    <div class="card" style="margin-bottom:0;">
        <div style="font-size:12px;color:var(--muted);">Titipan DP Pelanggan (Belum Lunas)</div>
        <strong style="font-size:18px;color:#fde68a;">Rp {{ number_format($summary['wallet_overview']['dp_held'], 0, ',', '.') }}</strong>
    </div>
</div>

{{-- Riwayat Transaksi untuk Pos Terpilih --}}
@if($selectedHistory !== null)
<div class="card" style="border-color:var(--accent);">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:12px;">
        <div>
            <h3 style="margin:0;">Riwayat: {{ $selectedHistory['label'] }}</h3>
            @if($selectedHistory['usage_note'])
                <div style="font-size:12.5px;color:var(--muted);">{{ $selectedHistory['usage_note'] }}</div>
            @endif
        </div>
        <a class="btn btn-sm btn-ghost no-print" href="{{ route('ledger.index', ['start_date' => $startDate, 'end_date' => $endDate]) }}">Tutup Riwayat</a>
    </div>

    <div style="overflow-x:auto;">
        <table>
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Sumber</th>
                    <th>Keterangan</th>
                    <th class="num">Bertambah (+)</th>
                    <th class="num">Berkurang (-)</th>
                    <th class="num">Saldo / Akumulasi</th>
                </tr>
            </thead>
            <tbody>
                <tr style="background:rgba(148,163,184,.08);">
                    <td>{{ $startDate }}</td>
                    <td><span class="badge">Saldo Awal</span></td>
                    <td><strong>Saldo sebelum {{ $startDate }}</strong></td>
                    <td class="num">-</td>
                    <td class="num">-</td>
                    <td class="num"><strong>Rp {{ number_format($selectedHistory['opening_balance'], 0, ',', '.') }}</strong></td>
                </tr>
                @forelse($selectedHistory['entries'] as $entry)
                    <tr>
                        <td style="white-space:nowrap;">{{ $entry['date'] }}</td>
                        <td>
                            <span class="badge">{{ $entry['source_label'] }}</span>
                            @if($entry['is_reversal'])
                                <span class="badge badge-warn">Pembatalan</span>
                            @endif
                        </td>
                        <td>
                            {{ $entry['description'] ?? '-' }}
                            @if($entry['transaction_code'])
                                <br><small style="color:var(--muted);">Ref: {{ $entry['transaction_code'] }}</small>
                            @endif
                        </td>
                        <td class="num money-in">{{ $entry['added'] > 0 ? '+ Rp '.number_format($entry['added'], 0, ',', '.') : '-' }}</td>
                        <td class="num money-out">{{ $entry['reduced'] > 0 ? '- Rp '.number_format($entry['reduced'], 0, ',', '.') : '-' }}</td>
                        <td class="num"><strong>Rp {{ number_format($entry['running_balance'], 0, ',', '.') }}</strong></td>
                    </tr>
                @empty
                    <tr><td colspan="6" style="color:var(--muted);text-align:center;">Belum ada transaksi pada periode ini.</td></tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr style="background:#0b1220;font-weight:700;">
                    <td colspan="3" style="text-align:right;">Total Periode & Saldo Akhir</td>
                    <td class="num money-in">+ Rp {{ number_format($selectedHistory['total_added'], 0, ',', '.') }}</td>
                    <td class="num money-out">- Rp {{ number_format($selectedHistory['total_reduced'], 0, ',', '.') }}</td>
                    <td class="num">Rp {{ number_format($selectedHistory['closing_balance'], 0, ',', '.') }}</td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>
@endif

{{-- 1. Dompet & Titipan --}}
<div class="card">
    <h3 style="margin-top:0;">1. Saldo Dompet & Titipan DP Pelanggan</h3>
    <table>
        <thead>
            <tr>
                <th>Nama Dompet / Titipan</th>
                <th class="num">Saldo Awal</th>
                <th class="num">Masuk (+)</th>
                <th class="num">Keluar (-)</th>
                <th class="num">Saldo Akhir</th>
                <th class="no-print" style="text-align:center;">Riwayat</th>
            </tr>
        </thead>
        <tbody>
        @foreach($summary['wallets'] as $item)
            <tr class="{{ $selectedAccount?->id === $item['id'] ? 'active-row' : '' }}">
                <td><strong>{{ $item['label'] }}</strong><br><small style="color:var(--muted);">{{ $item['usage_note'] }}</small></td>
                <td class="num">Rp {{ number_format($item['opening'], 0, ',', '.') }}</td>
                <td class="num money-in">+ Rp {{ number_format($item['added'], 0, ',', '.') }}</td>
                <td class="num money-out">- Rp {{ number_format($item['reduced'], 0, ',', '.') }}</td>
                <td class="num"><strong>Rp {{ number_format($item['closing'], 0, ',', '.') }}</strong></td>
                <td class="no-print" style="text-align:center;">
                    <a class="btn btn-sm {{ $selectedAccount?->id === $item['id'] ? 'btn-ok' : 'btn-ghost' }}" href="{{ route('ledger.index', ['start_date' => $startDate, 'end_date' => $endDate, 'coa_id' => $item['id']]) }}">
                        Lihat ({{ $item['entry_count'] }})
                    </a>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>

{{-- 2. Pos Pemasukan & Pengeluaran --}}
<div class="grid" style="grid-template-columns:repeat(auto-fit, minmax(460px, 1fr));">
    <div class="card">
        <h3 style="margin-top:0;color:#86efac;">2. Ringkasan Pemasukan Periode Ini</h3>
        <table>
            <thead><tr><th>Jenis Pemasukan</th><th class="num">Total Periode</th><th class="no-print" style="text-align:center;">Detail</th></tr></thead>
            <tbody>
            @foreach($summary['income_categories'] as $item)
                <tr class="{{ $selectedAccount?->id === $item['id'] ? 'active-row' : '' }}">
                    <td><strong>{{ $item['label'] }}</strong></td>
                    <td class="num money-in"><strong>Rp {{ number_format($item['net_period'], 0, ',', '.') }}</strong></td>
                    <td class="no-print" style="text-align:center;">
                        <a class="btn btn-sm btn-ghost" href="{{ route('ledger.index', ['start_date' => $startDate, 'end_date' => $endDate, 'coa_id' => $item['id']]) }}">Lihat ({{ $item['entry_count'] }})</a>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>

    <div class="card">
        <h3 style="margin-top:0;color:#fca5a5;">3. Ringkasan Pengeluaran & Bagi Hasil</h3>
        <table>
            <thead><tr><th>Jenis Pengeluaran</th><th class="num">Total Periode</th><th class="no-print" style="text-align:center;">Detail</th></tr></thead>
            <tbody>
            @foreach($summary['expense_categories'] as $item)
                <tr class="{{ $selectedAccount?->id === $item['id'] ? 'active-row' : '' }}">
                    <td><strong>{{ $item['label'] }}</strong></td>
                    <td class="num money-out"><strong>Rp {{ number_format($item['net_period'], 0, ',', '.') }}</strong></td>
                    <td class="no-print" style="text-align:center;">
                        <a class="btn btn-sm btn-ghost" href="{{ route('ledger.index', ['start_date' => $startDate, 'end_date' => $endDate, 'coa_id' => $item['id']]) }}">Lihat ({{ $item['entry_count'] }})</a>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>

{{-- 4. Catatan Peralatan & Modal (Info Non-Tunai) --}}
<div class="card">
    <h3 style="margin-top:0;">4. Catatan Peralatan Studio & Modal Pemilik (Non-Tunai)</h3>
    <table>
        <thead><tr><th>Pos Catatan</th><th class="num">Total Akumulasi</th><th class="no-print" style="text-align:center;">Detail</th></tr></thead>
        <tbody>
        @foreach($summary['other_categories'] as $item)
            <tr class="{{ $selectedAccount?->id === $item['id'] ? 'active-row' : '' }}">
                <td>
                    <strong>{{ $item['label'] }}</strong>
                    @if($item['is_non_cash'])<span class="badge badge-warn">Info Non-Tunai</span>@endif
                </td>
                <td class="num">Rp {{ number_format($item['closing'], 0, ',', '.') }}</td>
                <td class="no-print" style="text-align:center;">
                    <a class="btn btn-sm btn-ghost" href="{{ route('ledger.index', ['start_date' => $startDate, 'end_date' => $endDate, 'coa_id' => $item['id']]) }}">Lihat ({{ $item['entry_count'] }})</a>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
@endsection
