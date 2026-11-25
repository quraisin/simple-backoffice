@extends('layouts.admin')

@section('title', 'Ubah '.$product->name)

@section('content')
    <div class="page-head"><div><p class="eyebrow">Product Management</p><h1>Ubah produk</h1><p class="muted">{{ $product->sku }} · {{ $product->name }}</p></div></div>
    @include('products.form')
@endsection
