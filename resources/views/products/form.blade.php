<form method="POST" enctype="multipart/form-data" action="{{ $product ? route('products.update', $product) : route('products.store') }}">
    @csrf
    @if ($product) @method('PUT') @endif

    <section class="panel">
        <h2>Informasi produk</h2>
        <div class="grid" style="margin-top: 18px">
            <div class="field">
                <label for="name">Nama produk</label>
                <input id="name" name="name" value="{{ old('name', $product?->name) }}" maxlength="255" required oninput="if (!document.getElementById('slug').dataset.edited) document.getElementById('slug').value = this.value.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '')">
            </div>
            <div class="field">
                <label for="slug">Slug</label>
                <input id="slug" name="slug" value="{{ old('slug', $product?->slug) }}" maxlength="255" oninput="this.dataset.edited = '1'" placeholder="Dibuat otomatis dari nama">
                <small>Harus unik. Biarkan kosong untuk membuat slug dari nama.</small>
            </div>
            <div class="field">
                <label for="sku">SKU</label>
                <input id="sku" name="sku" value="{{ old('sku', $product?->sku) }}" maxlength="64" placeholder="Otomatis: PRD-000001">
                <small>Biarkan kosong agar SKU dibuat otomatis. SKU harus unik.</small>
            </div>
            <div class="field">
                <label for="status">Status</label>
                <select id="status" name="status" required>
                    <option value="inactive" @selected(old('status', $product?->status ?? 'inactive') === 'inactive')>Nonaktif</option>
                    <option value="active" @selected(old('status', $product?->status ?? 'inactive') === 'active')>Aktif</option>
                </select>
            </div>
            <div class="field">
                <label for="price">Harga (IDR)</label>
                <input id="price" name="price" type="number" min="0" max="1000000000" step="1" value="{{ old('price', $product?->price) }}" required>
            </div>
            <div class="field">
                <label for="promo_price">Harga promo (IDR)</label>
                <input id="promo_price" name="promo_price" type="number" min="0" max="1000000000" step="1" value="{{ old('promo_price', $product?->promo_price) }}">
                <small>Opsional, harus lebih rendah dari harga normal. Pajak ditangani pada tahap Cart/Orders.</small>
            </div>
            <div class="field">
                <label for="description">Deskripsi</label>
                <textarea id="description" name="description" maxlength="10000">{{ old('description', $product?->description) }}</textarea>
            </div>
            @unless ($product)
                <div class="field">
                    <label>Stok awal</label>
                    <p class="muted">Produk dibuat dengan stok 0. Tambahkan stok melalui penyesuaian stok setelah produk dibuat agar pergerakan tercatat.</p>
                </div>
            @endunless
        </div>
        <p class="muted" style="margin: 5px 0 0">Kategori dapat ditambahkan setelah Product Category Management tersedia. Produk tetap dapat aktif tanpa kategori.</p>
    </section>

    <section class="panel">
        <h2>Gambar produk</h2>
        <p class="muted">WEBP, JPG, JPEG, atau PNG; rasio 1:1; minimal 500×500 px; maksimal 500 KB per file.</p>
        <div class="grid" style="margin-top: 17px">
            <div class="field">
                <label for="primary_image">Gambar utama {{ $product ? '(opsional jika tidak diganti)' : '(wajib)' }}</label>
                <input id="primary_image" name="primary_image" type="file" accept="image/webp,image/jpeg,image/png" @required(! $product)>
                @if ($product?->images->firstWhere('role', 'primary'))
                    <small>Gambar saat ini: {{ basename($product->images->firstWhere('role', 'primary')->path) }}</small>
                @endif
            </div>
            <div class="field">
                <label for="gallery_images">Gambar galeri (maksimal 3)</label>
                <input id="gallery_images" name="gallery_images[]" type="file" accept="image/webp,image/jpeg,image/png" multiple>
                <small>Hapus gambar lama di bawah sebelum menggantinya jika batas galeri tercapai.</small>
            </div>
        </div>
        @if ($product)
            <div class="grid">
                @foreach ($product->images->where('role', 'gallery') as $image)
                    <label class="check">
                        <input type="checkbox" name="remove_gallery_ids[]" value="{{ $image->id }}">
                        <img src="{{ asset('storage/'.$image->path) }}" alt="Gambar galeri" width="72" height="72" style="object-fit: cover; border-radius: 7px">
                        <span>Hapus gambar ini</span>
                    </label>
                @endforeach
            </div>
        @endif
    </section>

    <div class="actions" style="margin-top: 18px">
        <button class="button primary" type="submit">{{ $product ? 'Simpan perubahan' : 'Buat produk' }}</button>
        <a class="button" href="{{ $product ? route('products.show', $product) : route('products.index') }}">Batal</a>
    </div>
</form>
