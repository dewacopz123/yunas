@extends('layouts.app')
@section('title', 'Sales & Pembayaran - Yunas Studio')

@section('content')
<h2>Modul Sales & Pembayaran</h2>

@if(auth('web')->user()->hasRole(['manajer', 'keuangan']))
<div class="card">
    <h3 style="margin-top:0;">Buat Order Baru (Harga Snapshot Terkunci)</h3>
    <form method="POST" action="{{ route('sales.store') }}" class="row">
        @csrf
        <div class="col">
            <label>Pelanggan</label>
            <select name="customer_id" required>
                @foreach($customers as $c)<option value="{{ $c->id }}">{{ $c->name }} ({{ $c->phone }})</option>@endforeach
            </select>
        </div>
        <div class="col">
            <label>Paket</label>
            <select name="package_id" required>
                @foreach($packages as $p)<option value="{{ $p->id }}">{{ $p->product_category }} {{ $p->package_tier }} - Rp {{ number_format($p->current_price, 0, ',', '.') }}</option>@endforeach
            </select>
        </div>
        <div class="col"><label>Sumber</label><select name="order_source"><option value="walk_in">walk_in</option><option value="web_booking">web_booking</option></select></div>
        <div class="col"><label>Tanggal Sesi</label><input type="date" name="session_date"></div>
        <div class="col"><label>Diskon</label><input type="number" name="discount_amount" value="0" min="0"></div>
        <div><button type="submit">Buat Order</button></div>
    </form>
</div>
@endif

@if($pendingAddons->isNotEmpty() && auth('web')->user()->hasRole(['keuangan']))
<div class="card">
    <h3 style="margin-top:0;">Pengajuan Add-on Menunggu Approval Keuangan</h3>
    <table>
        <thead><tr><th>Order</th><th>Pelanggan</th><th>Item</th><th>Qty</th><th>Subtotal</th><th>Aksi</th></tr></thead>
        <tbody>
        @foreach($pendingAddons as $addon)
            <tr>
                <td>{{ $addon->sale->order_code }}</td>
                <td>{{ $addon->sale->customer->name }}</td>
                <td>{{ $addon->item_name_snapshot }}</td>
                <td>{{ $addon->qty }}</td>
                <td>Rp {{ number_format($addon->subtotal, 0, ',', '.') }}</td>
                <td>
                    <form method="POST" action="{{ route('addons.review', $addon) }}" style="display:inline">@csrf<input type="hidden" name="decision" value="approved"><button class="btn-ok" type="submit">Approve</button></form>
                    <form method="POST" action="{{ route('addons.review', $addon) }}" style="display:inline">@csrf<input type="hidden" name="decision" value="rejected"><button class="btn-danger" type="submit">Tolak</button></form>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
@endif

<div class="card">
    <h3 style="margin-top:0;">Daftar Order</h3>
    <table>
        <thead><tr><th>Kode</th><th>Pelanggan</th><th>Paket (Snapshot)</th><th>Total / Dibayar</th><th>Status</th><th>Aksi</th></tr></thead>
        <tbody>
        @forelse($sales as $sale)
            <tr>
                <td><strong>{{ $sale->order_code }}</strong><br><small>{{ $sale->invoice_number }}</small></td>
                <td>{{ $sale->customer->name }}</td>
                <td>{{ $sale->package_name_snapshot }}<br><small>Rp {{ number_format($sale->price_snapshot, 0, ',', '.') }}</small></td>
                <td>Rp {{ number_format($sale->total_amount, 0, ',', '.') }}<br><small>Paid: Rp {{ number_format($sale->amount_paid, 0, ',', '.') }}</small></td>
                <td><span class="badge">{{ $sale->payment_status }}</span> <span class="badge">{{ $sale->process_status }}</span></td>
                <td>
                    @if(auth('web')->user()->hasRole(['keuangan']) && $sale->payment_status !== 'batal')
                        <form method="POST" action="{{ route('sales.payments.store', $sale) }}" class="row" style="margin-bottom:6px;">
                            @csrf
                            <select name="payment_type" style="width:auto;"><option value="dp">dp</option><option value="pelunasan">pelunasan</option><option value="lunas">lunas</option><option value="tambahan">tambahan</option></select>
                            <select name="payment_method" style="width:auto;"><option value="kas">kas</option><option value="transfer">transfer</option><option value="qris">qris</option></select>
                            <input type="number" name="amount" placeholder="Nominal" style="width:110px;" required>
                            <button type="submit">Bayar</button>
                        </form>
                    @endif
                    @if(auth('web')->user()->hasRole(['fotografer']))
                        <form method="POST" action="{{ route('sales.drive-raw', $sale) }}" class="row" style="margin-bottom:4px;">@csrf<input type="text" name="drive_link_raw" placeholder="Drive RAW" value="{{ $sale->drive_link_raw }}" style="width:160px;"><button type="submit">RAW</button></form>
                    @endif
                    @if(auth('web')->user()->hasRole(['editor']))
                        <form method="POST" action="{{ route('sales.drive-result', $sale) }}" class="row">@csrf<input type="text" name="drive_link_result" placeholder="Drive Result" value="{{ $sale->drive_link_result }}" style="width:160px;"><button type="submit">Result</button></form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="6">Belum ada order.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
