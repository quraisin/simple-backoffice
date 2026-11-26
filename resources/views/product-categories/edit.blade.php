@extends('layouts.admin')

@section('title', 'Ubah '.$category->name)

@section('content')
    <div class="page-head">
        <div><p class="eyebrow">Product Category Management / Edit</p><h1>Ubah kategori</h1><p class="muted">{{ $category->name }}</p></div>
    </div>
    @include('product-categories.form', ['category' => $category])
@endsection
