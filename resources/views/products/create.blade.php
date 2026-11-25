@extends('layouts.admin')

@section('title', 'Tambah produk')

@section('content')
    <div class="page-head"><div><p class="eyebrow">Product Management</p><h1>Tambah produk</h1><p class="muted">Produk baru akan dibuat dengan status nonaktif dan stok nol.</p></div></div>
    @include('products.form', ['product' => null])
@endsection
