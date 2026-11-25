@extends('layouts.admin')

@section('title', 'Ubah admin')

@section('content')
    <div class="page-head">
        <div><p class="eyebrow">Admin Management</p><h1>Ubah admin</h1><p class="muted">Perbarui profil, role, atau permission langsung.</p></div>
    </div>
    @include('admin-management.form')
@endsection
