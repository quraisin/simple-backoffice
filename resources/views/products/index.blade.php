@extends('layouts.admin')

@section('title', 'Products')

@section('content')
    <div class="page-head">
        <div><p class="eyebrow">Catalog</p><h1>Product Management</h1><p class="muted">Kelola produk, harga, stok, dan status.</p></div>
        <div class="actions">
            @can('products.view') <a class="button" href="{{ route('products.audit') }}">Audit log</a> @endcan
            @can('products.export') <a class="button" href="{{ route('products.export') }}">Export CSV</a> @endcan
            @can('products.create') <a class="button primary" href="{{ route('products.create') }}">Tambah produk</a> @endcan
        </div>
    </div>

    <section class="panel">
        <form class="toolbar" method="GET" action="{{ route('products.index') }}">
            <div class="field"><label for="search">Cari nama atau status</label><input id="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Nama produk / active / inactive"></div>
            <div class="field compact"><label for="status">Filter status</label><select id="status" name="status"><option value="">Semua status</option><option value="active" @selected(($filters['status'] ?? '') === 'active')>Aktif</option><option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>Nonaktif</option></select></div>
            <div class="field compact"><label for="deleted">Data</label><select id="deleted" name="deleted"><option value="">Aktif dan nonaktif</option><option value="only" @selected(($filters['deleted'] ?? '') === 'only')>Terhapus</option><option value="all" @selected(($filters['deleted'] ?? '') === 'all')>Semua termasuk terhapus</option></select></div>
            <button class="button" type="submit">Terapkan</button>
            <a class="button" href="{{ route('products.index') }}">Reset</a>
        </form>
    </section>

    @can('products.import')
        <section class="panel">
            <div class="section-head"><div><h2>Import CSV</h2><p class="muted">Header wajib: `name,price`. Opsional: `sku,slug,description,promo_price,stock,status`.</p></div></div>
            <form class="toolbar" method="POST" action="{{ route('products.import') }}" enctype="multipart/form-data">
                @csrf
                <div class="field"><label for="file">File CSV</label><input id="file" name="file" type="file" accept=".csv,text/csv" required></div>
                <button class="button" type="submit">Import produk</button>
            </form>
            @if (session('import_errors'))
                <details style="margin-top: 14px"><summary>{{ count(session('import_errors')) }} baris gagal</summary><ul class="muted">@foreach (session('import_errors') as $message)<li>{{ $message }}</li>@endforeach</ul></details>
            @endif
        </section>
    @endcan

    <section class="panel">
        <div class="table-wrap">
            <table>
                <thead><tr><th>Produk</th><th>Stok</th><th>Harga</th><th>Harga promo</th><th>Status</th><th>Aksi</th></tr></thead>
                <tbody>
                    @forelse ($products as $product)
                        <tr>
                            <td>
                                <div style="display:flex;align-items:center;gap:11px;min-width:180px">
                                    @if ($product->images->firstWhere('role', 'primary'))
                                        <img src="{{ asset('storage/'.$product->images->firstWhere('role', 'primary')->path) }}" alt="" width="42" height="42" style="object-fit:cover;border-radius:7px">
                                    @else
                                        <span class="mark" style="width:42px;height:42px">P</span>
                                    @endif
                                    <span><strong>{{ $product->name }}</strong><br><small class="muted">{{ $product->sku }}</small></span>
                                </div>
                                @if ($product->trashed()) <span class="badge inactive" style="margin-top:7px">Soft deleted</span> @endif
                            </td>
                            <td>{{ number_format($product->stock, 0, ',', '.') }}</td>
                            <td>Rp {{ number_format($product->price, 0, ',', '.') }}</td>
                            <td>{{ $product->promo_price !== null ? 'Rp '.number_format($product->promo_price, 0, ',', '.') : '—' }}</td>
                            <td><span class="badge {{ $product->status === 'active' && ! $product->trashed() ? 'active' : 'inactive' }}">{{ $product->status === 'active' ? 'Aktif' : 'Nonaktif' }}</span></td>
                            <td><a class="button" href="{{ route('products.show', $product) }}">Detail</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="muted">Belum ada produk yang cocok.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination">
            <span>Menampilkan {{ $products->firstItem() ?? 0 }}–{{ $products->lastItem() ?? 0 }} dari {{ $products->total() }} produk</span>
            <div class="actions">@if ($products->previousPageUrl())<a class="button" href="{{ $products->previousPageUrl() }}">Sebelumnya</a>@endif @if ($products->nextPageUrl())<a class="button" href="{{ $products->nextPageUrl() }}">Berikutnya</a>@endif</div>
        </div>
    </section>
@endsection
