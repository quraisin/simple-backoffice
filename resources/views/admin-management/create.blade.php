@extends('layouts.admin')

@section('title', 'Tambah admin')

@section('content')
    <div class="page-head">
        <div><p class="eyebrow">Admin Management</p><h1>Tambah admin</h1><p class="muted">Buat akun baru dan tentukan akses langsungnya.</p></div>
    </div>
    @include('admin-management.form', ['admin' => null])
@endsection
