@extends('layouts.admin')

@section('title', $category->name)

@section('content')
    <div class="page-head">
        <div><p class="eyebrow">Product Category Management / Detail</p><h1>{{ $category->name }}</h1><p class="muted">{{ $category->slug }}</p></div>
        <div class="actions">
            <a class="button" href="{{ route('product-categories.index', ['deleted' => $category->trashed() ? 'only' : null]) }}">Kembali</a>
            @unless ($category->trashed())
                @can('product-categories.update') <a class="button primary" href="{{ route('product-categories.edit', $category) }}">Ubah kategori</a> @endcan
            @endunless
        </div>
    </div>

    @if ($category->trashed()) <div class="errors">Kategori ini sudah dihapus. Relasi produk yang dilepas tidak dipulihkan otomatis.</div> @endif

    <section class="panel">
        <div class="detail-grid">
            <div><div class="detail-label">Nama kategori</div><div class="detail-value">{{ $category->name }}</div></div>
            <div><div class="detail-label">Slug</div><div class="detail-value">{{ $category->slug }}</div></div>
            <div><div class="detail-label">Parent</div><div class="detail-value">{{ $category->parent?->name ?? '—' }}</div></div>
            <div><div class="detail-label">Dibuat</div><div class="detail-value">{{ $category->created_at->format('d M Y H:i') }}</div></div>
            <div><div class="detail-label">Diperbarui</div><div class="detail-value">{{ $category->updated_at->format('d M Y H:i') }}</div></div>
            <div><div class="detail-label">Dihapus</div><div class="detail-value">{{ $category->deleted_at?->format('d M Y H:i') ?? '—' }}</div></div>
        </div>
    </section>

    @unless ($category->trashed())
        @if ($category->children->isNotEmpty())
            <section class="panel">
                <div class="section-head"><div><h2>Kategori child</h2><p class="muted">Child akan menjadi kategori root jika parent dihapus.</p></div></div>
                <div class="actions">@foreach ($category->children as $child)<a class="button" href="{{ route('product-categories.show', $child) }}">{{ $child->name }}</a>@endforeach</div>
            </section>
        @endif
        @can('product-categories.delete')
            <section class="panel">
                <div class="section-head"><div><h2>Hapus kategori</h2><p class="muted">Relasi produk dan parent akan dilepas. Child akan menjadi kategori root.</p></div></div>
                <form method="POST" action="{{ route('product-categories.destroy', $category) }}" onsubmit="return confirm('Hapus kategori {{ $category->name }}? Relasi produk akan dilepas.')">
                    @csrf @method('DELETE')<button class="button danger" type="submit">Hapus kategori</button>
                </form>
            </section>
        @endcan
    @else
        @can('product-categories.restore')
            <section class="panel"><form method="POST" action="{{ route('product-categories.restore', $category) }}">@csrf @method('PATCH')<button class="button primary" type="submit">Pulihkan kategori</button></form></section>
        @endcan
    @endunless

    <section class="panel">
        <div class="section-head"><div><h2>Produk terkait</h2><p class="muted">Relasi produk dikelola melalui form produk.</p></div></div>
        <div class="table-wrap"><table><thead><tr><th>Produk</th><th>SKU</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
            @forelse ($products as $product)
                <tr><td>{{ $product->name }}</td><td>{{ $product->sku }}</td><td>{{ $product->status === 'active' ? 'Aktif' : 'Nonaktif' }}</td><td><a class="button" href="{{ route('products.show', $product) }}">Detail produk</a></td></tr>
            @empty
                <tr><td colspan="4" class="muted">Belum ada produk terkait.</td></tr>
            @endforelse
        </tbody></table></div>
        <div class="pagination"><span>Halaman {{ $products->currentPage() }} dari {{ max(1, $products->lastPage()) }}</span><div class="actions">@if ($products->previousPageUrl())<a class="button" href="{{ $products->previousPageUrl() }}">Sebelumnya</a>@endif @if ($products->nextPageUrl())<a class="button" href="{{ $products->nextPageUrl() }}">Berikutnya</a>@endif</div></div>
    </section>

    <section class="panel">
        <div class="section-head"><div><h2>Audit kategori</h2><p class="muted">Riwayat perubahan kategori dan parent-child.</p></div></div>
        <div class="table-wrap"><table><thead><tr><th>Waktu</th><th>Event</th><th>Pelaku</th><th>Metadata</th></tr></thead><tbody>
            @forelse ($audits as $audit)
                <tr><td>{{ $audit->created_at->format('d M Y H:i') }}</td><td>{{ $audit->event }}</td><td>{{ $audit->actor?->email ?? 'System' }}</td><td><details><summary>Lihat</summary><pre style="max-width:380px;overflow:auto;white-space:pre-wrap;color:#8A8DA6;font-size:11px">{{ json_encode($audit->metadata, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre></details></td></tr>
            @empty
                <tr><td colspan="4" class="muted">Belum ada audit.</td></tr>
            @endforelse
        </tbody></table></div>
    </section>
@endsection
