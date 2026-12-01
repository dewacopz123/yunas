@extends('layouts.app')
@section('title', 'Peralatan Studio - Yunas Studio')

@section('content')
<h2>Peralatan & Inventaris Studio</h2>

@if(auth('web')->user()->hasRole(['manajer', 'fotografer', 'editor']))
<div class="card">
    <h3 style="margin-top:0;">Ajukan Pembelian Peralatan Baru</h3>
    <form method="POST" action="{{ route('assets.store') }}" class="row">
        @csrf
        <div class="col"><label>Nama Peralatan</label><input type="text" name="asset_name" required></div>
        <div class="col"><label>Harga Beli (Rp)</label><input type="number" name="acquisition_cost" min="1" required></div>
        <div class="col"><label>Perkiraan Masa Pakai (Bulan)</label><input type="number" name="useful_life_months" value="60" min="1" required></div>
        <div><button type="submit">Ajukan</button></div>
    </form>
</div>
@endif

<div class="card">
    <table>
        <thead><tr><th>Kode</th><th>Nama Peralatan</th><th>Harga Beli</th><th>Status</th><th>No. Catatan</th><th>Aksi</th></tr></thead>
        <tbody>
        @forelse($assets as $asset)
            <tr>
                <td>{{ $asset->asset_code }}</td>
                <td>{{ $asset->asset_name }} (masa pakai {{ $asset->useful_life_months }} bln)</td>
                <td>Rp {{ number_format($asset->acquisition_cost, 0, ',', '.') }}</td>
                <td><span class="badge">{{ $asset->status }}</span></td>
                <td>{{ $asset->journal?->journal_code ?? '-' }}</td>
                <td>
                    @if($asset->status === 'pending' && auth('web')->user()->hasRole(['pemilik']))
                        <form method="POST" action="{{ route('assets.approve', $asset) }}" style="display:inline">@csrf<button class="btn-ok" type="submit">Setujui</button></form>
                        <form method="POST" action="{{ route('assets.reject', $asset) }}" style="display:inline">@csrf<input type="text" name="rejection_note" placeholder="Alasan tolak" style="width:120px;" required><button class="btn-danger" type="submit">Tolak</button></form>
                    @endif
                    @if(in_array($asset->status, ['aktif', 'rawat'], true) && auth('web')->user()->hasRole(['keuangan']))
                        <form method="POST" action="{{ route('assets.depreciate', $asset) }}" style="display:inline">@csrf<input type="month" name="period_month" value="{{ now()->format('Y-m') }}" style="width:140px;" required><button type="submit">Catat Penyusutan</button></form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="6">Belum ada data peralatan studio.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
