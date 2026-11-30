@extends('layouts.app')
@section('title', 'Jurnal Umum - Yunas Studio')

@section('content')
<style>
    .num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
    .acc-entry { display: flex; justify-content: space-between; align-items: baseline; gap: 10px; padding: 3px 0; border-bottom: 1px dashed rgba(148, 163, 184, .18); }
    .acc-entry:last-child { border-bottom: none; }
    .acc-debit { color: #86efac; }
    .acc-credit { color: #fde68a; }
    .btn-sm { padding: 4px 10px; font-size: 12px; }
    .btn-ghost { background: transparent; border: 1px solid var(--border); color: var(--text); }
    .badge-ok { background: rgba(34, 197, 94, .2); color: #86efac; }
    .badge-err { background: rgba(239, 68, 68, .2); color: #fca5a5; }
    .badge-warn { background: rgba(245, 158, 11, .2); color: #fde68a; }
    .jrn-input-table { width: 100%; border-collapse: collapse; font-size: 12.5px; background: #162032; border: 1px solid var(--border); margin-top: 8px; }
    .jrn-input-table th { background: #0b1220; padding: 7px 10px; color: var(--muted); }
    .jrn-input-table td { padding: 7px 10px; border-top: 1px solid var(--border); }
    .jrn-input-table tfoot td { background: #0b1220; font-weight: 700; }
    .pagination-bar { display: flex; justify-content: space-between; align-items: center; gap: 12px; margin-top: 14px; font-size: 13px; color: var(--muted); flex-wrap: wrap; }
    .pagination-links { display: flex; gap: 6px; align-items: center; }
    .pagination-links a, .pagination-links span { padding: 5px 10px; border-radius: 6px; border: 1px solid var(--border); }
    .pagination-links .active { background: var(--accent); color: #020617; font-weight: 700; border-color: var(--accent); }
</style>

<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:14px;">
    <div>
        <h2 style="margin:0;">Jurnal Umum Double-Entry (Immutable)</h2>
        @if(!empty($lockedPeriods))
            <div style="font-size:12.5px;color:var(--muted);margin-top:4px;">
                Periode Tutup Buku (Terkunci / Period Lock):
                @foreach($lockedPeriods as $lp)
                    <span class="badge badge-warn">{{ $lp }}</span>
                @endforeach
            </div>
        @endif
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <a class="btn btn-ghost" href="{{ route('ledger.index') }}">Buku Besar &rarr;</a>
        <a class="btn btn-ghost" href="{{ route('reports.index') }}">Laba Rugi & Neraca &rarr;</a>
    </div>
</div>

@if(auth('web')->user()->hasRole(['keuangan']))
<div class="card">
    <h3 style="margin-top:0;">Input Jurnal Manual / Majemuk (Compound Double-Entry)</h3>
    <form method="POST" action="{{ route('journals.store') }}" id="compound-journal-form">
        @csrf
        <div class="row" style="margin-bottom:10px;">
            <div class="col" style="max-width:170px;">
                <label>Tanggal Jurnal</label>
                <input type="date" name="journal_date" value="{{ old('journal_date', now()->toDateString()) }}" required>
            </div>
            <div class="col" style="max-width:165px;">
                <label>Tipe Referensi</label>
                <select name="reference_type" required>
                    <option value="adj" @selected(old('reference_type', 'adj') === 'adj')>adj (Penyesuaian)</option>
                    <option value="sale" @selected(old('reference_type') === 'sale')>sale</option>
                    <option value="payment" @selected(old('reference_type') === 'payment')>payment</option>
                    <option value="exp" @selected(old('reference_type') === 'exp')>exp</option>
                    <option value="asset" @selected(old('reference_type') === 'asset')>asset</option>
                    <option value="depr" @selected(old('reference_type') === 'depr')>depr</option>
                    <option value="pay" @selected(old('reference_type') === 'pay')>pay</option>
                    <option value="bap" @selected(old('reference_type') === 'bap')>bap</option>
                </select>
            </div>
            <div class="col" style="max-width:175px;">
                <label>Kode Transaksi (Opsional)</label>
                <input type="text" name="transaction_code" value="{{ old('transaction_code') }}" placeholder="ADJ-001">
            </div>
            <div class="col" style="max-width:185px;">
                <label>PIC (Opsional)</label>
                <input type="text" name="pic_name" value="{{ old('pic_name') }}" placeholder="Nama PIC">
            </div>
            <div class="col">
                <label>Keterangan Jurnal</label>
                <input type="text" name="description" value="{{ old('description') }}" placeholder="Contoh: Reklasifikasi kas atau penyesuaian beban" required>
            </div>
        </div>

        <div style="display:flex;justify-content:space-between;align-items:center;margin-top:12px;">
            <strong style="font-size:13px;color:var(--muted);">Baris Akun (`TB_T_JOURNAL_LINES` — Setiap baris isi Debit ATAU Kredit saja)</strong>
            <button type="button" class="btn-sm btn-warn" id="add-journal-line-btn">+ Tambah Baris Akun</button>
        </div>

        <table class="jrn-input-table">
            <thead>
                <tr>
                    <th style="width:48%;">Akun COA (Debit Account / Credit Account)</th>
                    <th style="width:22%;">Debit (Rp)</th>
                    <th style="width:22%;">Kredit (Rp)</th>
                    <th style="width:8%;">Hapus</th>
                </tr>
            </thead>
            <tbody id="journal-lines-tbody">
                <tr class="jrn-line-row">
                    <td>
                        <select name="lines[0][coa_id]" required>
                            <option value="">-- Pilih Akun COA (Debit) --</option>
                            @foreach($coaAccounts as $acc)
                                <option value="{{ $acc->id }}">{{ $acc->account_code }} - {{ $acc->account_name }} ({{ $acc->normal_balance }})</option>
                            @endforeach
                        </select>
                    </td>
                    <td><input type="number" step="0.01" min="0" name="lines[0][debit]" class="jrn-debit" value="0" placeholder="0"></td>
                    <td><input type="number" step="0.01" min="0" name="lines[0][credit]" class="jrn-credit" value="0" placeholder="0"></td>
                    <td><button type="button" class="btn-sm btn-danger remove-jrn-line-btn" disabled>&times;</button></td>
                </tr>
                <tr class="jrn-line-row">
                    <td>
                        <select name="lines[1][coa_id]" required>
                            <option value="">-- Pilih Akun COA (Kredit) --</option>
                            @foreach($coaAccounts as $acc)
                                <option value="{{ $acc->id }}">{{ $acc->account_code }} - {{ $acc->account_name }} ({{ $acc->normal_balance }})</option>
                            @endforeach
                        </select>
                    </td>
                    <td><input type="number" step="0.01" min="0" name="lines[1][debit]" class="jrn-debit" value="0" placeholder="0"></td>
                    <td><input type="number" step="0.01" min="0" name="lines[1][credit]" class="jrn-credit" value="0" placeholder="0"></td>
                    <td><button type="button" class="btn-sm btn-danger remove-jrn-line-btn" disabled>&times;</button></td>
                </tr>
            </tbody>
            <tfoot>
                <tr>
                    <td style="text-align:right;">
                        Total & Status Keseimbangan:
                        <span id="jrn-balance-badge" class="badge badge-warn">ISI NOMINAL</span>
                    </td>
                    <td class="num acc-debit" id="jrn-total-debit">Rp 0</td>
                    <td class="num acc-credit" id="jrn-total-credit">Rp 0</td>
                    <td></td>
                </tr>
            </tfoot>
        </table>

        <div style="margin-top:12px;text-align:right;">
            <button type="submit" id="jrn-submit-btn">Simpan Jurnal Berimbang</button>
        </div>
    </form>
</div>
@endif

<div class="card">
    <form method="GET" action="{{ route('journals.index') }}" class="row" style="margin-bottom:14px;">
        <div class="col">
            <label style="font-size:12px;color:var(--muted);">Cari Kode Jurnal / Transaksi / Keterangan</label>
            <input type="text" name="q" value="{{ $q }}" placeholder="Cari JRN-001, ORD-, EXP-...">
        </div>
        <div class="col" style="max-width:165px;">
            <label style="font-size:12px;color:var(--muted);">Referensi</label>
            <select name="reference_type">
                <option value="">Semua Tipe</option>
                @foreach(['sale', 'payment', 'exp', 'asset', 'depr', 'pay', 'bap', 'adj'] as $ref)
                    <option value="{{ $ref }}" @selected($referenceType === $ref)>{{ $ref }}</option>
                @endforeach
            </select>
        </div>
        <div class="col" style="max-width:260px;">
            <label style="font-size:12px;color:var(--muted);">Filter Akun COA</label>
            <select name="coa_id">
                <option value="">Semua Akun</option>
                @foreach($coaAccounts as $acc)
                    <option value="{{ $acc->id }}" @selected($coaId === $acc->id)>{{ $acc->account_code }} - {{ $acc->account_name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <button type="submit">Filter</button>
            @if($q !== '' || $referenceType !== '' || $coaId !== null)
                <a class="btn btn-ghost" href="{{ route('journals.index') }}">Reset</a>
            @endif
        </div>
    </form>

    <div style="overflow-x:auto;">
        <table>
            <thead>
                <tr>
                    <th>Kode Jurnal</th>
                    <th>Tanggal</th>
                    <th>Referensi & Keterangan</th>
                    <th style="min-width:250px;">Debit Account</th>
                    <th style="min-width:250px;">Credit Account</th>
                    <th>Koreksi Pemilik</th>
                </tr>
            </thead>
            <tbody>
            @forelse($journals as $journal)
                @php
                    $debitLines = $journal->debitLines();
                    $creditLines = $journal->creditLines();
                @endphp
                <tr>
                    <td>
                        <strong>{{ $journal->journal_code }}</strong>
                        @if($journal->transaction_code)
                            <br><small style="color:var(--muted);">{{ $journal->transaction_code }}</small>
                        @endif
                    </td>
                    <td style="white-space:nowrap;">{{ $journal->journal_date }}</td>
                    <td>
                        <span class="badge">{{ $journal->reference_type }}</span>
                        @if($journal->pic_name)
                            <small style="color:var(--muted);">({{ $journal->pic_name }})</small>
                        @endif
                        <br><small>{{ $journal->description }}</small>
                    </td>
                    <td>
                        @foreach($debitLines as $line)
                            <div class="acc-entry">
                                <span>
                                    <a href="{{ route('ledger.index', ['coa_id' => $line->coa_id]) }}">
                                        <code class="acc-debit">{{ $line->coaAccount->account_code }}</code>
                                        {{ $line->coaAccount->account_name }}
                                    </a>
                                </span>
                                <strong class="num acc-debit">Rp {{ number_format((float) $line->debit, 0, ',', '.') }}</strong>
                            </div>
                        @endforeach
                    </td>
                    <td>
                        @foreach($creditLines as $line)
                            <div class="acc-entry">
                                <span>
                                    <a href="{{ route('ledger.index', ['coa_id' => $line->coa_id]) }}">
                                        <code class="acc-credit">{{ $line->coaAccount->account_code }}</code>
                                        {{ $line->coaAccount->account_name }}
                                    </a>
                                </span>
                                <strong class="num acc-credit">Rp {{ number_format((float) $line->credit, 0, ',', '.') }}</strong>
                            </div>
                        @endforeach
                    </td>
                    <td>
                        @if($journal->reversed_journal_id)
                            <span class="badge badge-warn">Pembalik #{{ $journal->reversed_journal_id }}</span>
                        @elseif(auth('web')->user()->hasRole(['pemilik']))
                            <form method="POST" action="{{ route('journals.reverse', $journal) }}" class="row">
                                @csrf
                                <input type="text" name="reason" placeholder="Alasan koreksi" style="width:130px;" required>
                                <button class="btn-sm btn-warn" type="submit">Balik</button>
                            </form>
                        @else
                            -
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6">Belum ada jurnal tercatat.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    @if($journals->hasPages())
        <div class="pagination-bar">
            <div>Menampilkan {{ $journals->firstItem() }}–{{ $journals->lastItem() }} dari {{ $journals->total() }} entri jurnal</div>
            <div class="pagination-links">
                @if($journals->onFirstPage())
                    <span>&laquo; Prev</span>
                @else
                    <a href="{{ $journals->previousPageUrl() }}">&laquo; Prev</a>
                @endif
                <span class="active">Hal {{ $journals->currentPage() }} / {{ $journals->lastPage() }}</span>
                @if($journals->hasMorePages())
                    <a href="{{ $journals->nextPageUrl() }}">Next &raquo;</a>
                @else
                    <span>Next &raquo;</span>
                @endif
            </div>
        </div>
    @endif
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const tbody = document.getElementById('journal-lines-tbody');
    const addBtn = document.getElementById('add-journal-line-btn');
    const totalDebitEl = document.getElementById('jrn-total-debit');
    const totalCreditEl = document.getElementById('jrn-total-credit');
    const badgeEl = document.getElementById('jrn-balance-badge');
    const submitBtn = document.getElementById('jrn-submit-btn');

    if (!tbody || !addBtn) return;

    let idx = 2;
    const coaOptions = tbody.querySelector('select')?.innerHTML || '';

    function fmt(n) {
        return 'Rp ' + Math.round(n).toLocaleString('id-ID');
    }

    function recalc() {
        let totalD = 0;
        let totalC = 0;
        let hasDoubleSide = false;
        const rows = tbody.querySelectorAll('.jrn-line-row');

        rows.forEach((row) => {
            const d = parseFloat(row.querySelector('.jrn-debit')?.value || '0') || 0;
            const c = parseFloat(row.querySelector('.jrn-credit')?.value || '0') || 0;
            if (d > 0 && c > 0) hasDoubleSide = true;
            totalD += d;
            totalC += c;
            const rm = row.querySelector('.remove-jrn-line-btn');
            if (rm) rm.disabled = rows.length <= 2;
        });

        totalDebitEl.textContent = fmt(totalD);
        totalCreditEl.textContent = fmt(totalC);

        const diff = Math.abs(totalD - totalC);
        if (hasDoubleSide) {
            badgeEl.textContent = '1 BARIS TIDAK BOLEH ISI D & K SEKALIGUS';
            badgeEl.className = 'badge badge-err';
            submitBtn.disabled = true;
        } else if (totalD <= 0 && totalC <= 0) {
            badgeEl.textContent = 'ISI NOMINAL';
            badgeEl.className = 'badge badge-warn';
            submitBtn.disabled = true;
        } else if (diff < 0.01) {
            badgeEl.textContent = 'SEIMBANG (D = K)';
            badgeEl.className = 'badge badge-ok';
            submitBtn.disabled = false;
        } else {
            badgeEl.textContent = 'SELISIH ' + fmt(diff);
            badgeEl.className = 'badge badge-err';
            submitBtn.disabled = true;
        }
    }

    tbody.addEventListener('input', function (e) {
        // Jika pengguna mengisi Debit > 0, otomatis nolkan Kredit pada baris yang sama (dan sebaliknya)
        if (e.target.classList.contains('jrn-debit') && parseFloat(e.target.value) > 0) {
            const cInput = e.target.closest('tr')?.querySelector('.jrn-credit');
            if (cInput) cInput.value = '0';
        } else if (e.target.classList.contains('jrn-credit') && parseFloat(e.target.value) > 0) {
            const dInput = e.target.closest('tr')?.querySelector('.jrn-debit');
            if (dInput) dInput.value = '0';
        }
        recalc();
    });

    tbody.addEventListener('click', function (e) {
        if (e.target.classList.contains('remove-jrn-line-btn')) {
            if (tbody.querySelectorAll('.jrn-line-row').length > 2) {
                e.target.closest('tr').remove();
                recalc();
            }
        }
    });

    addBtn.addEventListener('click', function () {
        const tr = document.createElement('tr');
        tr.className = 'jrn-line-row';
        tr.innerHTML = `
            <td><select name="lines[${idx}][coa_id]" required>${coaOptions}</select></td>
            <td><input type="number" step="0.01" min="0" name="lines[${idx}][debit]" class="jrn-debit" value="0"></td>
            <td><input type="number" step="0.01" min="0" name="lines[${idx}][credit]" class="jrn-credit" value="0"></td>
            <td><button type="button" class="btn-sm btn-danger remove-jrn-line-btn">&times;</button></td>
        `;
        idx++;
        tbody.appendChild(tr);
        recalc();
    });

    recalc();
});
</script>
@endsection
