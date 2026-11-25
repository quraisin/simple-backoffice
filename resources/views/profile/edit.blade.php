@extends('layouts.admin')

@section('title', 'Profil')

@section('content')
    <div class="page-head"><div><p class="eyebrow">Account</p><h1>Profil admin</h1><p class="muted">Ubah password untuk akun {{ auth()->user()->email }}.</p></div></div>

    <section class="panel" style="max-width: 650px">
        <div class="section-head"><div><h2>Ganti password</h2><p class="muted">Gunakan password saat ini untuk mengonfirmasi perubahan.</p></div></div>
        <form method="POST" action="{{ route('profile.password.update') }}">
            @csrf @method('PUT')
            <div class="field"><label for="current_password">Password saat ini</label><input id="current_password" name="current_password" type="password" autocomplete="current-password" required></div>
            <div class="field"><label for="password">Password baru</label><input id="password" name="password" type="password" minlength="8" autocomplete="new-password" required></div>
            <div class="field"><label for="password_confirmation">Konfirmasi password baru</label><input id="password_confirmation" name="password_confirmation" type="password" minlength="8" autocomplete="new-password" required></div>
            <button class="button primary" type="submit">Simpan password</button>
        </form>
    </section>
@endsection
