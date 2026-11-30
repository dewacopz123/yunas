@extends('layouts.app')
@section('title', 'Presensi ADMS - Yunas Studio')

@section('content')
<h2>Presensi ADMS / Local Bridge</h2>

@if(auth('web')->user()->hasRole(['keuangan']))
<div class="card">
    <h3 style="margin-top:0;">Sinkronisasi Manual Retry</h3>
    <form method="POST" action="{{ route('attendances.manual-retry') }}" class="row">
        @csrf
        <div class="col"><label>Pegawai</label><select name="user_id">@foreach($staff as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select></div>
        <div class="col"><label>Tanggal</label><input type="date" name="attendance_date" value="{{ now()->toDateString() }}" required></div>
        <div class="col"><label>Masuk</label><input type="time" name="check_in"></div>
        <div class="col"><label>Pulang</label><input type="time" name="check_out"></div>
        <div class="col"><label>Status</label><select name="status"><option value="hadir">hadir</option><option value="izin">izin</option><option value="alpha">alpha</option><option value="libur">libur</option></select></div>
        <div><button type="submit">Sinkronkan</button></div>
    </form>
</div>
@endif

<div class="card">
    <table>
        <thead><tr><th>Tanggal</th><th>Pegawai</th><th>Masuk</th><th>Pulang</th><th>Sumber</th><th>Status</th></tr></thead>
        <tbody>
        @forelse($attendances as $att)
            <tr>
                <td>{{ $att->attendance_date }}</td>
                <td>{{ $att->user?->name }}</td>
                <td>{{ $att->check_in ?? '-' }}</td>
                <td>{{ $att->check_out ?? '-' }}</td>
                <td><span class="badge">{{ $att->sync_source }}</span></td>
                <td><span class="badge">{{ $att->status }}</span></td>
            </tr>
        @empty
            <tr><td colspan="6">Belum ada data presensi.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
