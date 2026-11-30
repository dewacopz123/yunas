@extends('layouts.app')
@section('title', 'Expense - Yunas Studio')

@section('content')
<style>
    .exp-header-row { cursor: pointer; transition: background .15s; }
    .exp-header-row:hover { background: rgba(56, 189, 248, .08); }
    .exp-detail-row { background: #0f172a; }
    .exp-detail-box { padding: 12px 16px; border-left: 3px solid var(--accent); margin: 4px 0; }
    .exp-detail-table { width: 100%; border-collapse: collapse; font-size: 12.5px; background: #162032; border: 1px solid var(--border); border-radius: 6px; overflow: hidden; }
    .exp-detail-table th { background: #0b1220; color: var(--muted); padding: 7px 10px; }
    .exp-detail-table td { padding: 7px 10px; border-top: 1px solid var(--border); }
    .exp-detail-table tfoot td { background: #0b1220; font-weight: 700; }
    .btn-sm { padding: 4px 9px; font-size: 12px; }
    .btn-ghost { background: transparent; border: 1px solid var(--border); color: var(--text); }
    .btn-ghost:hover { border-color: var(--accent); color: var(--accent); }
    .badge-ok { background: rgba(34, 197, 94, .2); color: #86efac; }
    .badge-warn { background: rgba(245, 158, 11, .2); color: #fde68a; }
    .pagination-bar { display: flex; justify-content: space-between; align-items: center; gap: 12px; margin-top: 14px; font-size: 13px; color: var(--muted); flex-wrap: wrap; }
    .pagination-links { display: flex; gap: 6px; align-items: center; }
    .pagination-links a, .pagination-links span { padding: 5px 10px; border-radius: 6px; border: 1px solid var(--border); }
    .pagination-links .active { background: var(--accent); color: #020617; font-weight: 700; border-color: var(--accent); }
</style>

<h2>Modul Expense (Master-Detail Pembelian & Rincian Barang)</h2>

@if(auth('web')->user()->hasRole(['manajer', 'keuangan']))
<div class="card">
    <h3 style="margin-top:0;">Input Pengeluaran (1 Nota / Multi-Barang)</h3>
    <form method="POST" action="{{ route('expenses.store') }}" id="expense-create-form">
        @csrf
        <div class="row" style="margin-bottom:14px;">
            <div class="col">
                <label>Tanggal Pembelian</label>
                <input type="datetime-local" name="expense_date" value="{{ old('expense_date', now()->format('Y-m-d\TH:i')) }}" required>
            </div>
            <div class="col">
                <label>Kategori</label>
                <input type="text" name="category" value="{{ old('category') }}" placeholder="Operasional Studio / Tenaga Lepas" required>
            </div>
            <div class="col">
                <label>Deskripsi Nota</label>
                <input type="text" name="description" value="{{ old('description') }}" placeholder="Belanja perlengkapan studio">
            </div>
            <div class="col">
                <label>File Nota</label>
                <input type="text" name="receipt_file" value="{{ old('receipt_file', 'nota-upload.jpg') }}" required>
            </div>
        </div>

        <div style="margin-bottom:10px;display:flex;justify-content:space-between;align-items:center;">
            <strong style="font-size:13px;color:var(--muted);">Detail Barang dalam Pembelian Ini (`TB_T_EXPENSE_ITEMS`)</strong>
            <button type="button" class="btn-sm btn-warn" id="add-expense-item-btn">+ Tambah Barang</button>
        </div>

        <table class="exp-detail-table" id="expense-items-input-table">
            <thead>
                <tr>
                    <th style="width:24%;">Pos COA</th>
                    <th style="width:32%;">Nama Barang / Jasa</th>
                    <th style="width:10%;">Qty</th>
                    <th style="width:16%;">Harga Satuan</th>
                    <th style="width:12%;">Subtotal</th>
                    <th style="width:6%;">Hapus</th>
                </tr>
            </thead>
            <tbody id="expense-items-tbody">
                <tr class="item-input-row">
                    <td>
                        <select name="items[0][coa_code]" required>
                            @foreach($expenseCoas as $coa)
                                <option value="{{ $coa->account_code }}">{{ $coa->account_code }} - {{ $coa->account_name }}</option>
                            @endforeach
                        </select>
                    </td>
                    <td><input type="text" name="items[0][item_name]" placeholder="Contoh: Kabel HDMI 5m" required></td>
                    <td><input type="number" name="items[0][qty]" class="item-qty" value="1" min="1" required></td>
                    <td><input type="number" name="items[0][unit_price]" class="item-price" min="1" placeholder="33500" required></td>
                    <td class="item-subtotal" style="font-weight:600;">Rp 0</td>
                    <td><button type="button" class="btn-sm btn-danger remove-item-btn" disabled>&times;</button></td>
                </tr>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="4" style="text-align:right;">Estimasi Total Pembelian</td>
                    <td colspan="2" id="expense-grand-total">Rp 0</td>
                </tr>
            </tfoot>
        </table>

        <div style="margin-top:12px;text-align:right;">
            <button type="submit">Simpan Nota Pengeluaran</button>
        </div>
    </form>
</div>
@endif

<div class="card">
    <div style="display:flex;justify-content:space-between;align-items:end;gap:12px;flex-wrap:wrap;margin-bottom:14px;">
        <form method="GET" action="{{ route('expenses.index') }}" class="row" style="flex:1 1 420px;">
            <div class="col">
                <label style="font-size:12px;color:var(--muted);">Cari Kode / Kategori / Nama Barang</label>
                <input type="text" name="q" value="{{ $q }}" placeholder="Cari EXP-D0001, Kabel, Listrik...">
            </div>
            <div class="col" style="max-width:190px;">
                <label style="font-size:12px;color:var(--muted);">Status Pembayaran</label>
                <select name="status">
                    <option value="">Semua Status</option>
                    <option value="belum_bayar" @selected($status === 'belum_bayar')>belum_bayar</option>
                    <option value="dp" @selected($status === 'dp')>dp</option>
                    <option value="lunas" @selected($status === 'lunas')>lunas</option>
                    <option value="batal" @selected($status === 'batal')>batal</option>
                </select>
            </div>
            <div>
                <button type="submit">Filter</button>
                @if($q !== '' || $status !== '')
                    <a class="btn btn-ghost" href="{{ route('expenses.index') }}">Reset</a>
                @endif
            </div>
        </form>
        <div style="display:flex;gap:8px;">
            <button type="button" class="btn-sm btn-ghost" id="expand-all-btn">Buka Semua Detail</button>
            <button type="button" class="btn-sm btn-ghost" id="collapse-all-btn">Tutup Semua</button>
        </div>
    </div>

    <div style="overflow-x:auto;">
        <table id="expense-master-detail-grid">
            <thead>
                <tr>
                    <th style="width:110px;">Detail</th>
                    <th>Kode & Sumber</th>
                    <th>Tanggal</th>
                    <th>Kategori & Deskripsi</th>
                    <th>Total / Terbayar</th>
                    <th>Status & Jurnal</th>
                    <th>Aksi Header</th>
                </tr>
            </thead>
            <tbody>
            @forelse($expenses as $index => $expense)
                @php
                    $isOpen = $openExpenseId !== null
                        ? ($openExpenseId === $expense->id)
                        : ($index === 0);
                    $verifiedItemsCount = $expense->items->where('is_verified', true)->count();
                    $totalItemsCount = $expense->items->count();
                @endphp
                {{-- Table Header Row (TB_T_EXPENSES) --}}
                <tr class="exp-header-row" data-expense-id="{{ $expense->id }}">
                    <td>
                        <button
                            type="button"
                            class="btn-sm btn-ghost toggle-detail-btn"
                            data-target="detail-row-{{ $expense->id }}"
                            aria-expanded="{{ $isOpen ? 'true' : 'false' }}"
                        >
                            <span class="toggle-icon">{{ $isOpen ? '▼' : '▶' }}</span>
                            {{ $totalItemsCount }} barang
                        </button>
                    </td>
                    <td>
                        <strong>{{ $expense->expense_code }}</strong><br>
                        <small style="color:var(--muted);">{{ $expense->input_source }} | {{ $expense->receipt_file }}</small>
                    </td>
                    <td>{{ $expense->expense_date?->format('Y-m-d H:i') }}</td>
                    <td>
                        <strong>{{ $expense->category }}</strong>
                        @if($expense->description)
                            <br><small style="color:var(--muted);">{{ $expense->description }}</small>
                        @endif
                    </td>
                    <td>
                        <strong>Rp {{ number_format((float) $expense->total_amount, 0, ',', '.') }}</strong><br>
                        <small style="color:var(--muted);">Bayar: Rp {{ number_format((float) $expense->amount_paid, 0, ',', '.') }}</small>
                    </td>
                    <td>
                        <span class="badge {{ $expense->payment_status === 'lunas' ? 'badge-ok' : 'badge-warn' }}">{{ $expense->payment_status }}</span>
                        <span class="badge {{ $expense->is_verified ? 'badge-ok' : 'badge-warn' }}">
                            {{ $expense->is_verified ? 'verified' : "cek {$verifiedItemsCount}/{$totalItemsCount}" }}
                        </span>
                        @if($expense->journal)
                            <br><small style="color:var(--accent);">{{ $expense->journal->journal_code }}</small>
                        @endif
                    </td>
                    <td onclick="event.stopPropagation();">
                        <div style="display:flex;flex-wrap:wrap;gap:5px;align-items:center;">
                            @if(auth('web')->user()->hasRole(['manajer', 'keuangan']))
                                <form method="POST" action="{{ route('expenses.copy', $expense) }}" style="display:inline">@csrf<button class="btn-sm" type="submit">Salin</button></form>
                                @if(! $expense->is_verified)
                                    <form method="POST" action="{{ route('expenses.verify', $expense) }}" style="display:inline">@csrf<button class="btn-sm btn-warn" type="submit">Verifikasi Semua</button></form>
                                @endif
                            @endif
                            @if(auth('web')->user()->hasRole(['keuangan']) && $expense->journal_id === null)
                                <form method="POST" action="{{ route('expenses.pay', $expense) }}" style="display:inline-flex;gap:4px;align-items:center;">
                                    @csrf
                                    <select name="payment_method" style="width:auto;padding:4px 6px;margin-top:0;font-size:12px;">
                                        <option value="kas">Kas (1-101)</option>
                                        <option value="transfer">Transfer (1-102)</option>
                                        <option value="qris">QRIS (1-102)</option>
                                    </select>
                                    <button class="btn-sm btn-ok" type="submit">Bayar</button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>

                {{-- Table Detail Row (TB_T_EXPENSE_ITEMS) --}}
                <tr id="detail-row-{{ $expense->id }}" class="exp-detail-row" style="{{ $isOpen ? '' : 'display:none;' }}">
                    <td colspan="7" style="padding:8px 14px;">
                        <div class="exp-detail-box">
                            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;font-size:12.5px;">
                                <span>
                                    <strong>Rincian Barang Pembelian {{ $expense->expense_code }}</strong>
                                    <span style="color:var(--muted);">— Dicatat oleh: {{ $expense->recorder?->name ?? '-' }}@if($expense->verifier) | Diverifikasi oleh: {{ $expense->verifier->name }}@endif</span>
                                </span>
                                <span class="badge">{{ $totalItemsCount }} Item</span>
                            </div>

                            <table class="exp-detail-table">
                                <thead>
                                    <tr>
                                        <th style="width:45px;">#</th>
                                        <th>Akun COA</th>
                                        <th>Nama Barang / Jasa</th>
                                        <th style="width:70px;text-align:right;">Qty</th>
                                        <th style="width:140px;text-align:right;">Harga Satuan</th>
                                        <th style="width:150px;text-align:right;">Subtotal</th>
                                        <th style="width:170px;text-align:center;">Verifikasi Item</th>
                                    </tr>
                                </thead>
                                <tbody>
                                @forelse($expense->items as $itemIdx => $item)
                                    <tr>
                                        <td>{{ $itemIdx + 1 }}</td>
                                        <td>
                                            <code>{{ $item->coaAccount?->account_code }}</code>
                                            <small style="color:var(--muted);">{{ $item->coaAccount?->account_name }}</small>
                                        </td>
                                        <td><strong>{{ $item->item_name }}</strong></td>
                                        <td style="text-align:right;">{{ number_format($item->qty, 0, ',', '.') }}</td>
                                        <td style="text-align:right;">Rp {{ number_format((float) $item->unit_price, 0, ',', '.') }}</td>
                                        <td style="text-align:right;"><strong>Rp {{ number_format((float) $item->amount, 0, ',', '.') }}</strong></td>
                                        <td style="text-align:center;">
                                            <span class="badge {{ $item->is_verified ? 'badge-ok' : 'badge-warn' }}">
                                                {{ $item->is_verified ? 'Verified' : 'Pending' }}
                                            </span>
                                            @if(auth('web')->user()->hasRole(['manajer', 'keuangan']) && $expense->journal_id === null)
                                                <form method="POST" action="{{ route('expense-items.toggle', $item) }}" style="display:inline;margin-left:4px;">
                                                    @csrf
                                                    <button type="submit" class="btn-sm btn-ghost">
                                                        {{ $item->is_verified ? 'Batal' : 'Centang' }}
                                                    </button>
                                                </form>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="7" style="color:var(--muted);text-align:center;">Tidak ada item barang.</td></tr>
                                @endforelse
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <td colspan="5" style="text-align:right;">Total Detail Barang ({{ $expense->expense_code }})</td>
                                        <td style="text-align:right;">Rp {{ number_format((float) $expense->items->sum('amount'), 0, ',', '.') }}</td>
                                        <td style="text-align:center;">{{ $verifiedItemsCount }} / {{ $totalItemsCount }} Verified</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7">Belum ada transaksi pengeluaran.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    @if($expenses->hasPages())
        <div class="pagination-bar">
            <div>Menampilkan {{ $expenses->firstItem() }}–{{ $expenses->lastItem() }} dari {{ $expenses->total() }} nota pengeluaran</div>
            <div class="pagination-links">
                @if($expenses->onFirstPage())
                    <span>&laquo; Prev</span>
                @else
                    <a href="{{ $expenses->previousPageUrl() }}">&laquo; Prev</a>
                @endif
                <span class="active">Hal {{ $expenses->currentPage() }} / {{ $expenses->lastPage() }}</span>
                @if($expenses->hasMorePages())
                    <a href="{{ $expenses->nextPageUrl() }}">Next &raquo;</a>
                @else
                    <span>Next &raquo;</span>
                @endif
            </div>
        </div>
    @endif
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // 1. Toggle Detail Table per baris Header Expense
    function setDetailState(btn, open) {
        const target = document.getElementById(btn.dataset.target);
        if (!target) return;
        target.style.display = open ? '' : 'none';
        btn.setAttribute('aria-expanded', open ? 'true' : 'false');
        const icon = btn.querySelector('.toggle-icon');
        if (icon) icon.textContent = open ? '▼' : '▶';
    }

    document.querySelectorAll('.toggle-detail-btn').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            e.stopPropagation();
            const isOpen = btn.getAttribute('aria-expanded') === 'true';
            setDetailState(btn, !isOpen);
        });
    });

    document.querySelectorAll('.exp-header-row').forEach(function (row) {
        row.addEventListener('click', function () {
            const btn = row.querySelector('.toggle-detail-btn');
            if (!btn) return;
            const isOpen = btn.getAttribute('aria-expanded') === 'true';
            setDetailState(btn, !isOpen);
        });
    });

    const expandAllBtn = document.getElementById('expand-all-btn');
    const collapseAllBtn = document.getElementById('collapse-all-btn');
    if (expandAllBtn) {
        expandAllBtn.addEventListener('click', function () {
            document.querySelectorAll('.toggle-detail-btn').forEach((btn) => setDetailState(btn, true));
        });
    }
    if (collapseAllBtn) {
        collapseAllBtn.addEventListener('click', function () {
            document.querySelectorAll('.toggle-detail-btn').forEach((btn) => setDetailState(btn, false));
        });
    }

    // 2. Form dinamis multi-barang untuk Input Pengeluaran
    const tbody = document.getElementById('expense-items-tbody');
    const addBtn = document.getElementById('add-expense-item-btn');
    const grandTotalEl = document.getElementById('expense-grand-total');

    if (tbody && addBtn && grandTotalEl) {
        let rowIndex = 1;
        const coaOptionsHtml = tbody.querySelector('select')?.innerHTML || '';

        function formatRupiah(num) {
            return 'Rp ' + Math.round(num).toLocaleString('id-ID');
        }

        function recalcTotals() {
            let grandTotal = 0;
            const rows = tbody.querySelectorAll('.item-input-row');
            rows.forEach(function (row) {
                const qty = parseFloat(row.querySelector('.item-qty')?.value || '0') || 0;
                const price = parseFloat(row.querySelector('.item-price')?.value || '0') || 0;
                const sub = qty * price;
                grandTotal += sub;
                const subEl = row.querySelector('.item-subtotal');
                if (subEl) subEl.textContent = formatRupiah(sub);
                const removeBtn = row.querySelector('.remove-item-btn');
                if (removeBtn) removeBtn.disabled = rows.length <= 1;
            });
            grandTotalEl.textContent = formatRupiah(grandTotal);
        }

        tbody.addEventListener('input', recalcTotals);
        tbody.addEventListener('click', function (e) {
            if (e.target.classList.contains('remove-item-btn')) {
                const rows = tbody.querySelectorAll('.item-input-row');
                if (rows.length > 1) {
                    e.target.closest('tr').remove();
                    recalcTotals();
                }
            }
        });

        addBtn.addEventListener('click', function () {
            const tr = document.createElement('tr');
            tr.className = 'item-input-row';
            tr.innerHTML = `
                <td><select name="items[${rowIndex}][coa_code]" required>${coaOptionsHtml}</select></td>
                <td><input type="text" name="items[${rowIndex}][item_name]" placeholder="Nama barang / jasa" required></td>
                <td><input type="number" name="items[${rowIndex}][qty]" class="item-qty" value="1" min="1" required></td>
                <td><input type="number" name="items[${rowIndex}][unit_price]" class="item-price" min="1" placeholder="0" required></td>
                <td class="item-subtotal" style="font-weight:600;">Rp 0</td>
                <td><button type="button" class="btn-sm btn-danger remove-item-btn">&times;</button></td>
            `;
            rowIndex++;
            tbody.appendChild(tr);
            recalcTotals();
        });

        recalcTotals();
    }
});
</script>
@endsection
