@extends('layouts.app')
@section('title', 'Catatan Kas Harian - Yunas Studio')

@section('content')
<style>
    .num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
    .money-in { color: #86efac; font-weight: 700; }
    .money-out { color: #fca5a5; font-weight: 700; }
    .money-note { color: #fde68a; font-weight: 600; }
    .btn-sm { padding: 4px 10px; font-size: 12px; }
    .btn-ghost { background: transparent; border: 1px solid var(--border); color: var(--text); }
    .badge-warn { background: rgba(245, 158, 11, .2); color: #fde68a; }
    .pagination-bar { display: flex; justify-content: space-between; align-items: center; gap: 12px; margin-top: 14px; font-size: 13px; color: var(--muted); flex-wrap: wrap; }
    .pagination-links { display: flex; gap: 6px; align-items: center; }
    .pagination-links a, .pagination-links span { padding: 5px 10px; border-radius: 6px; border: 1px solid var(--border); }
    .pagination-links .active { background: var(--accent); color: #020617; font-weight: 700; border-color: var(--accent); }
</style>

<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:14px;">
    <div>
        <h2 style="margin:0;">Catatan Kas Harian (Otomatis)</h2>
        <div style="font-size:13px;color:var(--muted);">
            Seluruh uang masuk & keluar tercatat <strong>otomatis</strong> setiap kali ada pembayaran di <strong>Pesanan</strong>, <strong>Pengeluaran</strong>, <strong>Peralatan</strong>, <strong>Gaji</strong>, atau <strong>Bagi Hasil</strong> (tanpa perlu input manual).
        </div>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <a class="btn btn-ghost" href="{{ route('ledger.index', ['start_date' => $startDate, 'end_date' => $endDate]) }}">Ringkasan Pos &rarr;</a>
        <a class="btn btn-ghost" href="{{ route('reports.index', ['start_date' => $startDate, 'end_date' => $endDate]) }}">Untung & Rugi &rarr;</a>
    </div>
</div>

{{-- Kartu Saldo Dompet & Arus Kas --}}
<div class="grid" style="margin-bottom:18px;">
    <div class="card" style="margin-bottom:0;">
        <div style="font-size:12px;color:var(--muted);">Saldo Uang Tunai di Studio (s.d. {{ $endDate }})</div>
        <strong style="font-size:18px;">Rp {{ number_format($walletOverview['cash_balance'], 0, ',', '.') }}</strong>
    </div>
    <div class="card" style="margin-bottom:0;">
        <div style="font-size:12px;color:var(--muted);">Saldo di Rekening Bank / QRIS (s.d. {{ $endDate }})</div>
        <strong style="font-size:18px;">Rp {{ number_format($walletOverview['bank_balance'], 0, ',', '.') }}</strong>
    </div>
    <div class="card" style="margin-bottom:0;">
        <div style="font-size:12px;color:var(--muted);">Total Uang Masuk ({{ $startDate }} s.d. {{ $endDate }})</div>
        <strong style="font-size:18px;" class="money-in">+ Rp {{ number_format($walletOverview['period_money_in'], 0, ',', '.') }}</strong>
    </div>
    <div class="card" style="margin-bottom:0;">
        <div style="font-size:12px;color:var(--muted);">Total Uang Keluar ({{ $startDate }} s.d. {{ $endDate }})</div>
        <strong style="font-size:18px;" class="money-out">- Rp {{ number_format($walletOverview['period_money_out'], 0, ',', '.') }}</strong>
    </div>
</div>

{{-- Filter Bar --}}
<div class="card">
    <form method="GET" action="{{ route('journals.index') }}" class="row" style="margin-bottom:14px;">
        <div class="col" style="max-width:155px;">
            <label style="font-size:12px;color:var(--muted);">Pilih Bulan</label>
            <input type="month" name="period_month" value="{{ $periodMonth }}" onchange="this.form.mode.value='month'; this.form.submit();">
            <input type="hidden" name="mode" value="range">
        </div>
        <div class="col" style="max-width:150px;">
            <label style="font-size:12px;color:var(--muted);">Dari Tanggal</label>
            <input type="date" name="start_date" value="{{ $startDate }}">
        </div>
        <div class="col" style="max-width:150px;">
            <label style="font-size:12px;color:var(--muted);">Sampai Tanggal</label>
            <input type="date" name="end_date" value="{{ $endDate }}">
        </div>
        <div class="col">
            <label style="font-size:12px;color:var(--muted);">Cari Keterangan / Kode</label>
            <input type="text" name="q" value="{{ $q }}" placeholder="Cari nama pelanggan, pesanan, belanja...">
        </div>
        <div class="col" style="max-width:185px;">
            <label style="font-size:12px;color:var(--muted);">Sumber Transaksi</label>
            <select name="source">
                <option value="">Semua Sumber</option>
                @foreach($sourceLabels as $key => $label)
                    <option value="{{ $key }}" @selected($source === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col" style="max-width:155px;">
            <label style="font-size:12px;color:var(--muted);">Dompet</label>
            <select name="wallet">
                <option value="">Semua Dompet</option>
                <option value="tunai" @selected($wallet === 'tunai')>Tunai Studio</option>
                <option value="bank" @selected($wallet === 'bank')>Bank / QRIS</option>
            </select>
        </div>
        <div>
            <button type="submit">Filter</button>
            <a class="btn btn-ghost" href="{{ route('journals.index') }}">Reset</a>
        </div>
    </form>

    <div style="overflow-x:auto;">
        <table>
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Sumber & Kode</th>
                    <th>Kategori & Keterangan</th>
                    <th>Dompet</th>
                    <th class="num">Uang Masuk (+)</th>
                    <th class="num">Uang Keluar (-)</th>
                    <th>Koreksi Pemilik</th>
                </tr>
            </thead>
            <tbody>
            @forelse($entries as $row)
                <tr>
                    <td style="white-space:nowrap;">{{ $row['date'] }}</td>
                    <td>
                        <span class="badge">{{ $row['source_label'] }}</span>
                        <br><small style="color:var(--muted);">{{ $row['transaction_code'] ?? $row['code'] }}</small>
                    </td>
                    <td>
                        <strong>{{ $row['category_summary'] }}</strong>
                        @if($row['description'])
                            <br><small style="color:var(--muted);">{{ $row['description'] }}</small>
                        @endif
                    </td>
                    <td><span class="badge {{ $row['is_non_cash'] ? 'badge-warn' : '' }}">{{ $row['wallet_label'] }}</span></td>
                    <td class="num">
                        @if($row['money_in'] > 0)
                            <span class="money-in">+ Rp {{ number_format($row['money_in'], 0, ',', '.') }}</span>
                        @elseif($row['is_non_cash'] && $row['non_cash_amount'] > 0)
                            <span class="money-note" title="Catatan non-tunai (tidak menambah/mengurangi uang kas)">Info: Rp {{ number_format($row['non_cash_amount'], 0, ',', '.') }}</span>
                        @else
                            -
                        @endif
                    </td>
                    <td class="num">
                        @if($row['money_out'] > 0)
                            <span class="money-out">- Rp {{ number_format($row['money_out'], 0, ',', '.') }}</span>
                        @else
                            -
                        @endif
                    </td>
                    <td>
                        @if($row['is_reversal'])
                            <span class="badge badge-warn">Catatan Pembatalan</span>
                        @elseif(auth('web')->user()->hasRole(['pemilik']))
                            <form method="POST" action="{{ route('journals.reverse', $row['journal']) }}" class="row">
                                @csrf
                                <input type="text" name="reason" placeholder="Alasan batal" style="width:120px;" required>
                                <button class="btn-sm btn-warn" type="submit">Batalkan</button>
                            </form>
                        @else
                            -
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" style="color:var(--muted);text-align:center;">Belum ada catatan kas pada periode ini.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    @if($entries->hasPages())
        <div class="pagination-bar">
            <div>Menampilkan {{ $entries->firstItem() }}–{{ $entries->lastItem() }} dari {{ $entries->total() }} catatan transaksi</div>
            <div class="pagination-links">
                @if($entries->onFirstPage())
                    <span>&laquo; Prev</span>
                @else
                    <a href="{{ $entries->previousPageUrl() }}">&laquo; Prev</a>
                @endif
                <span class="active">Hal {{ $entries->currentPage() }} / {{ $entries->lastPage() }}</span>
                @if($entries->hasMorePages())
                    <a href="{{ $entries->nextPageUrl() }}">Next &raquo;</a>
                @else
                    <span>Next &raquo;</span>
                @endif
            </div>
        </div>
    @endif
</div>
@endsection
