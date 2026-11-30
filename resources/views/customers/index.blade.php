@extends('layouts.app')
@section('title', 'Pelanggan - Yunas Studio')

@section('content')
<h2>Master Pelanggan (TB_M_CUSTOMERS)</h2>

@if(auth('web')->user()->hasRole(['manajer', 'keuangan']))
<div class="card">
    <h3 style="margin-top:0;">Tambah Pelanggan</h3>
    <form method="POST" action="{{ route('customers.store') }}" class="row">
        @csrf
        <div class="col"><label>Nama</label><input type="text" name="name" required></div>
        <div class="col"><label>No. HP (Unik)</label><input type="text" name="phone" required></div>
        <div class="col"><label>Email</label><input type="email" name="email"></div>
        <div class="col"><label>Sumber</label><select name="source"><option value="walk_in">walk_in</option><option value="web_booking">web_booking</option></select></div>
        <div class="col"><label>Password Portal</label><input type="password" name="portal_password"></div>
        <div><button type="submit">Simpan</button></div>
    </form>
</div>
@endif

<div class="card">
    <form method="GET" action="{{ route('customers.index') }}" class="row" style="margin-bottom:12px;">
        <div class="col"><input type="text" name="q" value="{{ $q }}" placeholder="Cari nama atau nomor HP..."></div>
        <div><button type="submit">Cari</button></div>
    </form>
    <table>
        <thead><tr><th>ID</th><th>Nama</th><th>No. HP</th><th>Email</th><th>Sumber</th></tr></thead>
        <tbody>
        @forelse($customers as $customer)
            <tr>
                <td>#{{ $customer->id }}</td>
                <td>{{ $customer->name }}</td>
                <td>{{ $customer->phone }}</td>
                <td>{{ $customer->email ?? '-' }}</td>
                <td><span class="badge">{{ $customer->source }}</span></td>
            </tr>
        @empty
            <tr><td colspan="5">Belum ada data pelanggan.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
