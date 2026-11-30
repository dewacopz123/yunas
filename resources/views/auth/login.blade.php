@extends('layouts.app')

@section('title', 'Login Internal - Yunas Studio')

@section('content')
<div class="card" style="max-width:440px;margin:40px auto;">
    <h2 style="margin-top:0;">Login Staf Internal</h2>
    <p style="color:var(--muted);font-size:13px;">Akun demo seeder: <code>owner</code>, <code>manajer</code>, <code>fotografer</code>, <code>editor</code>, <code>keuangan</code> (password: <code>password</code>).</p>
    <form method="POST" action="{{ route('login.post') }}">
        @csrf
        <div style="margin-bottom:12px;">
            <label>Username</label>
            <input type="text" name="username" value="{{ old('username') }}" required autofocus>
        </div>
        <div style="margin-bottom:16px;">
            <label>Password</label>
            <input type="password" name="password" required>
        </div>
        <button type="submit" style="width:100%;">Masuk</button>
    </form>
    <div style="margin-top:14px;font-size:13px;text-align:center;">
        Pelanggan? <a href="{{ route('portal.login') }}">Masuk ke Portal Pelanggan</a>
    </div>
</div>
@endsection
