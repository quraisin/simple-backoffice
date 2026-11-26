@extends('layouts.admin')

@section('title', 'Product Categories')

@section('content')
    <div class="page-head">
        <div><p class="eyebrow">Catalog</p><h1>Product Categories</h1><p class="muted">Kelola kategori dan hubungan kategori dengan produk.</p></div>
        <div class="actions">
            @can('product-categories.view') <a class="button" href="{{ route('product-categories.audit') }}">Audit log</a> @endcan
            @can('product-categories.create') <a class="button primary" href="{{ route('product-categories.create') }}">Tambah kategori</a> @endcan
        </div>
    </div>

    <section class="panel">
        <form class="toolbar" method="GET" action="{{ route('product-categories.index') }}">
            <div class="field"><label for="search">Cari nama atau slug</label><input id="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Nama kategori / slug"></div>
            <div class="field compact"><label for="deleted">Cakupan data</label><select id="deleted" name="deleted"><option value="">Kategori tersedia</option><option value="only" @selected(($filters['deleted'] ?? '') === 'only')>Hanya terhapus</option><option value="all" @selected(($filters['deleted'] ?? '') === 'all')>Semua termasuk terhapus</option></select></div>
            <button class="button" type="submit">Terapkan</button>
            <a class="button" href="{{ route('product-categories.index') }}">Reset</a>
        </form>
    </section>

    <section class="panel">
        <div class="table-wrap">
            <table>
                <thead><tr><th>Nama</th><th>Slug</th><th>Parent</th><th>Jumlah child</th><th>Produk</th><th>Aksi</th></tr></thead>
                <tbody>
                    @forelse ($categories as $category)
                        <tr>
                            <td><strong>{{ $category->parent_id ? '↳ ' : '' }}{{ $category->name }}</strong>@if ($category->trashed())<br><span class="badge inactive">Terhapus</span>@endif</td>
                            <td>{{ $category->slug }}</td>
                            <td>{{ $category->parent?->name ?? '—' }}</td>
                            <td>{{ $category->children_count }}</td>
                            <td>{{ $category->products_count }}</td>
                            <td><div class="actions"><a class="button" href="{{ route('product-categories.show', $category) }}">Detail</a></div></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="muted">Belum ada kategori yang cocok.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination"><span>Menampilkan {{ $categories->firstItem() ?? 0 }}–{{ $categories->lastItem() ?? 0 }} dari {{ $categories->total() }} kategori</span><div class="actions">@if ($categories->previousPageUrl())<a class="button" href="{{ $categories->previousPageUrl() }}">Sebelumnya</a>@endif @if ($categories->nextPageUrl())<a class="button" href="{{ $categories->nextPageUrl() }}">Berikutnya</a>@endif</div></div>
    </section>
@endsection
