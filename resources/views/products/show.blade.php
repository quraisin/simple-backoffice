@extends('layouts.admin')

@section('title', $product->name)

@section('content')
    <div class="page-head">
        <div><p class="eyebrow">Product Management / Detail</p><h1>{{ $product->name }}</h1><p class="muted">{{ $product->sku }} · {{ $product->slug }}</p></div>
        <div class="actions">
            <a class="button" href="{{ route('products.index', ['deleted' => $product->trashed() ? 'only' : null]) }}">Kembali</a>
            @unless ($product->trashed())
                @can('products.update') <a class="button primary" href="{{ route('products.edit', $product) }}">Ubah produk</a> @endcan
                @can('products.create')
                    <form method="POST" action="{{ route('products.duplicate', $product) }}">@csrf<button class="button" type="submit">Duplikasi</button></form>
                @endcan
            @endunless
        </div>
    </div>

    @if ($product->trashed())
        <div class="errors">Produk ini sudah di-soft-delete. Produk lama tetap dipertahankan untuk riwayat cart dan order.</div>
    @endif

    <section class="panel">
        <div class="grid">
            <div>
                @if ($product->images->firstWhere('role', 'primary'))
                    <button class="product-image-trigger" type="button" data-product-image data-image-index="0" aria-label="Perbesar gambar utama {{ $product->name }}">
                        <img src="{{ asset('storage/'.$product->images->firstWhere('role', 'primary')->path) }}" alt="Gambar utama {{ $product->name }}" style="display:block;width:min(100%,420px);aspect-ratio:1;object-fit:cover;border-radius:12px">
                    </button>
                @else
                    <div class="muted">Belum ada gambar utama.</div>
                @endif
                @if ($product->images->where('role', 'gallery')->isNotEmpty())
                    <div class="actions" style="margin-top:12px">
                        @foreach ($product->images->where('role', 'gallery')->values() as $index => $image)
                            <button class="product-image-trigger product-gallery-thumb" type="button" data-product-image data-image-index="{{ $index + 1 }}" aria-label="Perbesar gambar galeri {{ $index + 1 }} {{ $product->name }}">
                                <img src="{{ asset('storage/'.$image->path) }}" alt="Galeri {{ $product->name }} nomor {{ $index + 1 }}" width="72" height="72" style="object-fit:cover;border-radius:8px">
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>
            <div class="detail-grid" style="align-content:start">
                <div><div class="detail-label">Nama</div><div class="detail-value">{{ $product->name }}</div></div>
                <div><div class="detail-label">SKU</div><div class="detail-value">{{ $product->sku }}</div></div>
                <div><div class="detail-label">Slug</div><div class="detail-value">{{ $product->slug }}</div></div>
                <div><div class="detail-label">Harga</div><div class="detail-value">Rp {{ number_format($product->price, 0, ',', '.') }}</div></div>
                <div><div class="detail-label">Harga promo</div><div class="detail-value">{{ $product->promo_price !== null ? 'Rp '.number_format($product->promo_price, 0, ',', '.') : '—' }}</div></div>
                <div><div class="detail-label">Harga berlaku</div><div class="detail-value">Rp {{ number_format($product->effectivePrice(), 0, ',', '.') }}</div></div>
                <div><div class="detail-label">Stok</div><div class="detail-value">{{ number_format($product->stock, 0, ',', '.') }}</div></div>
                <div><div class="detail-label">Status</div><div class="detail-value"><span class="badge {{ $product->status === 'active' && ! $product->trashed() ? 'active' : 'inactive' }}">{{ $product->status === 'active' ? 'Aktif' : 'Nonaktif' }}</span></div></div>
                <div><div class="detail-label">Dibuat</div><div class="detail-value">{{ $product->created_at->format('d M Y H:i') }}</div></div>
                <div style="grid-column:1/-1"><div class="detail-label">Deskripsi</div><div class="detail-value">{{ $product->description ?: '—' }}</div></div>
                @can('product-categories.view')
                    <div style="grid-column:1/-1"><div class="detail-label">Kategori</div><div class="detail-value">
                        @forelse ($product->categories as $category)
                            <a class="badge" href="{{ route('product-categories.show', $category) }}">{{ $category->parent ? $category->parent->name.' / ' : '' }}{{ $category->name }}</a>
                        @empty
                            <span class="muted">Belum ada kategori.</span>
                        @endforelse
                    </div></div>
                @endcan
            </div>
        </div>
    </section>

    @if ($product->images->isNotEmpty())
        <dialog class="product-lightbox" id="product-lightbox" aria-label="Galeri gambar {{ $product->name }}">
            <div class="product-lightbox-header">
                <span id="product-lightbox-count" class="muted" aria-live="polite"></span>
                <button class="button" type="button" data-lightbox-close aria-label="Tutup galeri">Tutup</button>
            </div>
            <div class="product-lightbox-viewer">
                <button class="button product-lightbox-nav" type="button" data-lightbox-previous aria-label="Gambar sebelumnya">‹</button>
                <img id="product-lightbox-image" src="" alt="">
                <button class="button product-lightbox-nav" type="button" data-lightbox-next aria-label="Gambar berikutnya">›</button>
            </div>
            <p class="product-lightbox-caption" id="product-lightbox-caption"></p>
        </dialog>
        <style>
            .product-image-trigger { display: block; padding: 0; border: 0; border-radius: 12px; background: transparent; cursor: zoom-in; }
            .product-image-trigger:focus-visible { outline: 2px solid #4ADE80; outline-offset: 4px; }
            .product-gallery-thumb { border-radius: 8px; }
            .product-lightbox { width: min(94vw, 1180px); max-width: none; max-height: 94vh; padding: 16px; overflow: hidden; border: 1px solid #2A2E3D; border-radius: 14px; background: #1A1D29; color: #EDEDF5; box-shadow: 0 25px 80px #000b; }
            .product-lightbox::backdrop { background: #000d; backdrop-filter: blur(4px); }
            .product-lightbox-header { display: flex; align-items: center; justify-content: space-between; gap: 14px; margin-bottom: 12px; }
            .product-lightbox-viewer { display: grid; grid-template-columns: auto minmax(0, 1fr) auto; align-items: center; gap: 14px; }
            .product-lightbox-viewer img { display: block; width: 100%; height: min(76vh, 850px); object-fit: contain; }
            .product-lightbox-nav { width: 42px; height: 48px; padding: 0; font-size: 27px; }
            .product-lightbox-caption { margin: 10px 0 0; color: #8A8DA6; text-align: center; font-size: 13px; }
            @media (max-width: 580px) { .product-lightbox { width: 96vw; padding: 10px; } .product-lightbox-viewer { grid-template-columns: 36px minmax(0, 1fr) 36px; gap: 5px; } .product-lightbox-viewer img { height: 70vh; } .product-lightbox-nav { width: 36px; } }
        </style>
        <script>
            (() => {
                const dialog = document.getElementById('product-lightbox');
                const triggers = [...document.querySelectorAll('[data-product-image]')];
                const image = document.getElementById('product-lightbox-image');
                const counter = document.getElementById('product-lightbox-count');
                const caption = document.getElementById('product-lightbox-caption');
                let activeIndex = 0;
                let opener = null;

                const showImage = (index) => {
                    activeIndex = (index + triggers.length) % triggers.length;
                    const trigger = triggers[activeIndex];
                    const thumbnail = trigger.querySelector('img');
                    image.src = thumbnail.src;
                    image.alt = thumbnail.alt;
                    caption.textContent = thumbnail.alt;
                    counter.textContent = `${activeIndex + 1} / ${triggers.length}`;
                };

                triggers.forEach((trigger, index) => trigger.addEventListener('click', () => {
                    opener = trigger;
                    showImage(index);
                    dialog.showModal();
                }));

                document.querySelector('[data-lightbox-close]').addEventListener('click', () => dialog.close());
                document.querySelector('[data-lightbox-previous]').addEventListener('click', () => showImage(activeIndex - 1));
                document.querySelector('[data-lightbox-next]').addEventListener('click', () => showImage(activeIndex + 1));
                dialog.addEventListener('click', (event) => {
                    if (event.target === dialog) dialog.close();
                });
                dialog.addEventListener('keydown', (event) => {
                    if (event.key === 'ArrowLeft') showImage(activeIndex - 1);
                    if (event.key === 'ArrowRight') showImage(activeIndex + 1);
                });
                dialog.addEventListener('close', () => opener?.focus());
            })();
        </script>
    @endif

    @unless ($product->trashed())
        @can('products.update')
            <section class="panel">
                <div class="section-head"><div><h2>Status produk</h2><p class="muted">Produk nonaktif tetap tersimpan untuk referensi cart/order lama.</p></div></div>
                <form method="POST" action="{{ route('products.status', $product) }}">
                    @csrf @method('PATCH')
                    <input type="hidden" name="status" value="{{ $product->status === 'active' ? 'inactive' : 'active' }}">
                    <button class="button {{ $product->status === 'active' ? 'danger' : 'primary' }}" type="submit">{{ $product->status === 'active' ? 'Nonaktifkan produk' : 'Aktifkan produk' }}</button>
                </form>
            </section>
        @endcan

        @can('products.stock-adjust')
            <section class="panel">
                <div class="section-head"><div><h2>Penyesuaian stok</h2><p class="muted">Semua perubahan stok tercatat di riwayat pergerakan.</p></div></div>
                <form method="POST" action="{{ route('products.stock', $product) }}">
                    @csrf
                    <div class="grid">
                        <div class="field"><label for="movement">Jenis</label><select id="movement" name="movement" required><option value="in">Stok masuk</option><option value="out">Stok keluar</option></select></div>
                        <div class="field"><label for="quantity">Jumlah</label><input id="quantity" name="quantity" type="number" min="1" step="1" required></div>
                    </div>
                    <div class="field"><label for="note">Catatan (opsional)</label><input id="note" name="note" maxlength="1000"></div>
                    <button class="button primary" type="submit">Simpan stok</button>
                </form>
            </section>
        @endcan

        @can('products.delete')
            <section class="panel">
                <div class="section-head"><div><h2>Soft delete</h2><p class="muted">Produk tetap dipertahankan untuk data cart/order lama.</p></div></div>
                <form method="POST" action="{{ route('products.destroy', $product) }}">
                    @csrf @method('DELETE')
                    <button class="button danger" type="submit">Hapus produk</button>
                </form>
            </section>
        @endcan
    @else
        @can('products.update')
            <section class="panel"><form method="POST" action="{{ route('products.restore', $product) }}">@csrf @method('PATCH')<button class="button primary" type="submit">Pulihkan produk</button></form></section>
        @endcan
    @endunless

    <section class="panel">
        <div class="section-head"><div><h2>Pergerakan stok</h2><p class="muted">Masuk/keluar dan saldo setelah perubahan.</p></div></div>
        <div class="table-wrap"><table><thead><tr><th>Waktu</th><th>Tipe</th><th>Jumlah</th><th>Sebelum</th><th>Sesudah</th><th>Sumber</th><th>Pelaku</th></tr></thead><tbody>
            @forelse ($stockMovements as $movement)
                <tr><td>{{ $movement->created_at->format('d M Y H:i') }}</td><td>{{ $movement->movement_type === 'in' ? 'Masuk' : 'Keluar' }}</td><td>{{ number_format($movement->quantity, 0, ',', '.') }}</td><td>{{ number_format($movement->stock_before, 0, ',', '.') }}</td><td>{{ number_format($movement->stock_after, 0, ',', '.') }}</td><td>{{ $movement->source_type ?: 'manual' }}</td><td>{{ $movement->actor?->email ?? 'System' }}</td></tr>
            @empty
                <tr><td colspan="7" class="muted">Belum ada pergerakan stok.</td></tr>
            @endforelse
        </tbody></table></div>
        <div class="pagination"><span>Halaman {{ $stockMovements->currentPage() }} dari {{ max(1, $stockMovements->lastPage()) }}</span><div class="actions">@if ($stockMovements->previousPageUrl())<a class="button" href="{{ $stockMovements->previousPageUrl() }}">Sebelumnya</a>@endif @if ($stockMovements->nextPageUrl())<a class="button" href="{{ $stockMovements->nextPageUrl() }}">Berikutnya</a>@endif</div></div>
    </section>

    <section class="panel">
        <div class="section-head"><div><h2>Audit produk</h2><p class="muted">Perubahan harga, stok, status, gambar, dan operasi produk.</p></div></div>
        <div class="table-wrap"><table><thead><tr><th>Waktu</th><th>Event</th><th>Pelaku</th><th>Metadata</th></tr></thead><tbody>
            @forelse ($audits as $entry)
                <tr><td>{{ $entry->created_at->format('d M Y H:i') }}</td><td>{{ $entry->event }}</td><td>{{ $entry->actor?->email ?? 'System' }}</td><td><details><summary>Lihat</summary><pre style="max-width:380px;overflow:auto;white-space:pre-wrap;color:#8A8DA6;font-size:11px">{{ json_encode($entry->metadata, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre></details></td></tr>
            @empty
                <tr><td colspan="4" class="muted">Belum ada audit.</td></tr>
            @endforelse
        </tbody></table></div>
        <div class="pagination"><span>Halaman {{ $audits->currentPage() }} dari {{ max(1, $audits->lastPage()) }}</span><div class="actions">@if ($audits->previousPageUrl())<a class="button" href="{{ $audits->previousPageUrl() }}">Sebelumnya</a>@endif @if ($audits->nextPageUrl())<a class="button" href="{{ $audits->nextPageUrl() }}">Berikutnya</a>@endif</div></div>
    </section>
@endsection
