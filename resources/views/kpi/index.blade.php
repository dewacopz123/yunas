@extends('layouts.app')
@section('title', 'KPI Harian & Bulanan - Yunas Studio')

@section('content')
<h2>Penilaian KPI Harian & Bulanan</h2>

@if($isSupervisor)
<div class="card">
    <h3 style="margin-top:0;">Input Tugas Harian</h3>
    <form method="POST" action="{{ route('kpi.tasks.store') }}" class="row">
        @csrf
        <div class="col"><label>Pegawai Tetap</label><select name="user_id">@foreach($permanentStaff as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select></div>
        <div class="col"><label>Tanggal</label><input type="date" name="task_date" value="{{ now()->toDateString() }}" required></div>
        <div class="col"><label>Tipe</label><select name="task_type"><option value="checklist_kpi">checklist_kpi</option><option value="apresiasi_non_kpi">apresiasi_non_kpi</option></select></div>
        <div class="col"><label>Deskripsi</label><input type="text" name="description" required></div>
        <div><button type="submit">Tambah Tugas</button></div>
    </form>
</div>

<div class="card">
    <h3 style="margin-top:0;">Hitung Evaluasi KPI Bulanan</h3>
    <form method="POST" action="{{ route('kpi.evaluate') }}" class="row">
        @csrf
        <div class="col"><label>Pegawai Tetap</label><select name="user_id">@foreach($permanentStaff as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select></div>
        <div class="col"><label>Periode</label><input type="month" name="period_month" value="{{ now()->format('Y-m') }}" required></div>
        <div class="col"><label>Pelanggaran Berat?</label><select name="major_violation"><option value="0">Tidak</option><option value="1">Ya</option></select></div>
        <div><button type="submit">Hitung KPI</button></div>
    </form>
</div>
@endif

<div class="card">
    <h3 style="margin-top:0;">Rekap Evaluasi KPI Bulanan</h3>
    <table>
        <thead><tr><th>Periode</th><th>Pegawai</th><th>Dasar</th><th>Apresiasi</th><th>Total</th><th>Keberatan</th><th>Status</th><th>Aksi</th></tr></thead>
        <tbody>
        @forelse($evaluations as $ev)
            <tr>
                <td>{{ $ev->period_month }}</td>
                <td>{{ $ev->user?->name }}</td>
                <td>{{ $ev->base_score }}</td>
                <td>{{ $ev->appreciation_pts }}</td>
                <td><strong>{{ $ev->total_score }}</strong></td>
                <td><span class="badge">{{ $ev->objection_status }}</span><br><small>Deadline: {{ $ev->objection_deadline }}</small></td>
                <td><span class="badge">{{ $ev->status }}</span></td>
                <td>
                    @if($ev->user_id === $user->id && auth('web')->user()->hasRole(['fotografer', 'editor']) && $ev->objection_status === 'none')
                        <form method="POST" action="{{ route('kpi.objection', $ev) }}" class="row">@csrf<input type="text" name="reason" placeholder="Alasan keberatan" style="width:140px;" required><button class="btn-warn" type="submit">Ajukan</button></form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="8">Belum ada evaluasi KPI.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="card">
    <h3 style="margin-top:0;">Daftar Tugas Harian</h3>
    <table>
        <thead><tr><th>Tanggal</th><th>Pegawai</th><th>Tipe</th><th>Deskripsi</th><th>Verifikasi</th><th>Aksi</th></tr></thead>
        <tbody>
        @forelse($tasks as $task)
            <tr>
                <td>{{ $task->task_date }}</td>
                <td>{{ $task->user?->name }}</td>
                <td><span class="badge">{{ $task->task_type }}</span></td>
                <td>{{ $task->description }}</td>
                <td><span class="badge">{{ $task->verification_status }}</span></td>
                <td>
                    @if($isSupervisor)
                        <form method="POST" action="{{ route('kpi.tasks.verify', $task) }}" style="display:inline">@csrf<input type="hidden" name="verification_status" value="approved"><button class="btn-ok" type="submit">Approve</button></form>
                        <form method="POST" action="{{ route('kpi.tasks.verify', $task) }}" style="display:inline">@csrf<input type="hidden" name="verification_status" value="rejected"><button class="btn-danger" type="submit">Tolak</button></form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="6">Belum ada tugas harian.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
