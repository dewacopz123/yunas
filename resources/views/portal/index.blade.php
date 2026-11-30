@extends('layouts.app')
@section('title', 'Portal Pelanggan - Pilih Foto & Add-on')

@section('content')
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
    <h2 style="margin:0;">Halo, {{ $customer->name }}</h2>
    <form method="POST" action="{{ route('portal.logout') }}">@csrf<button class="btn-danger" type="submit">Keluar Portal</button></form>
</div>

@if($activeSale)
<div class="card">
    <h3 style="margin-top:0;">Order {{ $activeSale->order_code }} — {{ $activeSale->package_name_snapshot }}</h3>
    <p>Total: Rp {{ number_format($activeSale->total_amount, 0, ',', '.') }} | Terbayar: Rp {{ number_format($activeSale->amount_paid, 0, ',', '.') }} | Status: <span class="badge">{{ $activeSale->payment_status }}</span></p>
</div>

<div class="card">
    <h3 style="margin-top:0;">Cari & Pilih Foto</h3>
    <form method="GET" action="{{ route('portal.index') }}" class="row" style="margin-bottom:14px;">
        <input type="hidden" name="sale_id" value="{{ $activeSale->id }}">
        <div class="col"><input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama file, ukuran cetak, atau catatan..."></div>
        <div class="col"><select name="selection_type"><option value="">Semua Tipe</option><option value="edit" @selected(request('selection_type')==='edit')>edit</option><option value="print" @selected(request('selection_type')==='print')>print</option><option value="extra_addon" @selected(request('selection_type')==='extra_addon')>extra_addon</option></select></div>
        <div class="col"><select name="status"><option value="">Semua Status</option><option value="submitted" @selected(request('status')==='submitted')>submitted</option><option value="approved" @selected(request('status')==='approved')>approved</option><option value="revisi" @selected(request('status')==='revisi')>revisi</option></select></div>
        <div><button type="submit">Cari Foto</button></div>
    </form>

    <form method="POST" action="{{ route('portal.photos.store', $activeSale) }}" class="row" style="margin-bottom:14px;">
        @csrf
        <div class="col"><input type="text" name="file_url" placeholder="Nama/URL file foto" required></div>
        <div class="col"><select name="selection_type"><option value="edit">edit</option><option value="print">print</option><option value="extra_addon">extra_addon</option></select></div>
        <div class="col"><input type="text" name="print_size" placeholder="Ukuran (mis. 4R / 10R)"></div>
        <div class="col"><input type="number" name="qty" value="1" min="1" required></div>
        <div class="col"><input type="text" name="note" placeholder="Catatan edit"></div>
        <div><button type="submit">Pilih Foto</button></div>
    </form>

    <table>
        <thead><tr><th>File</th><th>Tipe</th><th>Ukuran</th><th>Qty</th><th>Catatan</th><th>Status</th></tr></thead>
        <tbody>
        @forelse($photos as $photo)
            <tr>
                <td>{{ $photo->file_url }}</td>
                <td><span class="badge">{{ $photo->selection_type }}</span></td>
                <td>{{ $photo->print_size ?? '-' }}</td>
                <td>{{ $photo->qty }}</td>
                <td>{{ $photo->note ?? '-' }}</td>
                <td><span class="badge">{{ $photo->status }}</span></td>
            </tr>
        @empty
            <tr><td colspan="6">Belum ada foto yang cocok dengan pencarian.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="card">
    <h3 style="margin-top:0;">Ajukan Add-on</h3>
    <form method="POST" action="{{ route('portal.addons.store', $activeSale) }}" class="row">
        @csrf
        <div class="col"><select name="additional_id">@foreach($additionals as $add)<option value="{{ $add->id }}">{{ $add->name }} - Rp {{ number_format($add->current_price, 0, ',', '.') }}</option>@endforeach</select></div>
        <div class="col"><input type="number" name="qty" value="1" min="1" required></div>
        <div><button class="btn-warn" type="submit">Ajukan Add-on</button></div>
    </form>
</div>
@else
<div class="card">Belum ada order terdaftar untuk akun pelanggan ini.</div>
@endif
@endsection
