@extends('layouts.app')
@section('title', 'Payroll & SK Bonus - Yunas Studio')

@section('content')
<h2>Payroll (Gaji Pokok + Bonus A & Bonus B)</h2>

@if(auth('web')->user()->hasRole(['keuangan']))
<div class="card">
    <h3 style="margin-top:0;">Hitung Payroll Bulanan Pegawai Tetap</h3>
    <form method="POST" action="{{ route('payrolls.calculate') }}" class="row">
        @csrf
        <div class="col"><label>Pegawai Tetap</label><select name="user_id">@foreach($permanentStaff as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select></div>
        <div class="col"><label>Periode</label><input type="month" name="period_month" value="{{ now()->format('Y-m') }}" required></div>
        <div><button type="submit">Hitung Payroll</button></div>
    </form>
</div>
@endif

<div class="card">
    <table>
        <thead><tr><th>Periode</th><th>Pegawai</th><th>Gaji Pokok</th><th>Bonus A</th><th>Bonus B</th><th>Total</th><th>Status</th><th>Aksi</th></tr></thead>
        <tbody>
        @forelse($payrolls as $pay)
            <tr>
                <td>{{ $pay->period_month }}</td>
                <td>{{ $pay->user?->name }}<br><small>{{ $pay->user?->role?->role_name }}</small></td>
                <td>Rp {{ number_format($pay->base_salary, 0, ',', '.') }}</td>
                <td>Rp {{ number_format($pay->bonus_a_omzet, 0, ',', '.') }}</td>
                <td>Rp {{ number_format($pay->bonus_b_kpi, 0, ',', '.') }}</td>
                <td><strong>Rp {{ number_format($pay->total_payout, 0, ',', '.') }}</strong></td>
                <td><span class="badge">{{ $pay->payment_status }}</span><br><small>{{ $pay->paid_date?->toDateString() ?? '-' }}</small></td>
                <td>
                    @if($pay->payment_status === 'draft' && auth('web')->user()->hasRole(['pemilik']))
                        <form method="POST" action="{{ route('payrolls.approve', $pay) }}" style="display:inline">@csrf<button class="btn-warn" type="submit">Approve Pemilik</button></form>
                    @endif
                    @if($pay->payment_status === 'draft' && auth('web')->user()->hasRole(['pemilik', 'keuangan']))
                        <form method="POST" action="{{ route('payrolls.pay', $pay) }}" style="display:inline">@csrf<input type="hidden" name="payment_method" value="transfer"><button class="btn-ok" type="submit">Bayar</button></form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="8">Belum ada data payroll.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
