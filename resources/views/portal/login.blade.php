@extends('layouts.app')
@section('title', 'Login Portal Pelanggan - Yunas Studio')

@section('content')
<div class="card" style="max-width:440px;margin:40px auto;">
    <h2 style="margin-top:0;">Portal Pelanggan Yunas Studio</h2>
    <p style="color:var(--muted);font-size:13px;">Pelanggan demo seeder: No HP <code>081200000001</code> (password: <code>pelanggan123</code>).</p>
    <form method="POST" action="{{ route('portal.login.post') }}">
        @csrf
        <div style="margin-bottom:12px;">
            <label>Nomor HP</label>
            <input type="text" name="phone" value="{{ old('phone') }}" required autofocus>
        </div>
        <div style="margin-bottom:16px;">
            <label>Password Portal</label>
            <input type="password" name="password" required>
        </div>
        <button type="submit" class="btn-warn" style="width:100%;">Masuk Portal</button>
    </form>
</div>
@endsection
