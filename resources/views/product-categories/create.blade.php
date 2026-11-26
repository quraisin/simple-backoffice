@extends('layouts.admin')

@section('title', 'Tambah kategori')

@section('content')
    <div class="page-head">
        <div><p class="eyebrow">Product Category Management</p><h1>Tambah kategori</h1><p class="muted">Kategori parent dapat memiliki kategori child satu tingkat di bawahnya.</p></div>
    </div>
    @include('product-categories.form', ['category' => null])
@endsection
