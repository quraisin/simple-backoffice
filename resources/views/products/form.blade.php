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
        @can('product-categories.view')
            @php
                $selectedCategoryIds = array_map('strval', old('categories', $product?->categories->pluck('id')->all() ?? []));
            @endphp
            <div class="field" style="margin-top:18px">
                <label for="category-search">Kategori produk (opsional)</label>
                <select id="categories" name="categories[]" multiple size="6" style="height:156px;min-height:156px">
                    @foreach ($categories as $parentCategory)
                        <option value="{{ $parentCategory->id }}" @selected(in_array((string) $parentCategory->id, $selectedCategoryIds, true))>{{ $parentCategory->name }} · Parent</option>
                        @foreach ($parentCategory->children as $childCategory)
                            <option value="{{ $childCategory->id }}" @selected(in_array((string) $childCategory->id, $selectedCategoryIds, true))>— {{ $childCategory->name }}</option>
                        @endforeach
                    @endforeach
                </select>
                <div class="category-tag-select" data-category-multiselect hidden>
                    <div class="category-tag-list" data-selected-tags aria-label="Kategori terpilih"></div>
                    <input id="category-search" type="text" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="category-options" autocomplete="off" placeholder="Ketik untuk mencari kategori…">
                    <div class="category-tag-options" id="category-options" role="listbox" aria-multiselectable="true" hidden></div>
                </div>
                @if ($categories->isEmpty()) <small>Belum ada kategori. Buat kategori terlebih dahulu untuk menghubungkannya dengan produk.</small> @endif
                <small>Ketik untuk mencari kategori, pilih dari daftar, atau klik × pada tag untuk melepas pilihan. Produk dapat memiliki beberapa kategori atau tanpa kategori.</small>
            </div>
            <style>
                .category-tag-select { position:relative; min-height:48px; padding:6px 9px; border:1px solid #34453c; border-radius:8px; background:#0f1713; }
                .category-tag-select:focus-within { border-color:#72a88c; box-shadow:0 0 0 3px #72a88c24; }
                .category-tag-list { display:inline-flex; align-items:center; flex-wrap:wrap; gap:6px; }
                .category-tag { display:inline-flex; align-items:center; gap:7px; max-width:100%; padding:4px 5px 4px 9px; border:1px solid #3d6652; border-radius:6px; background:#20372b; color:#dcebe1; font-size:12px; }
                .category-tag-label { overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
                .category-tag-remove { display:grid; place-items:center; width:21px; height:21px; padding:0; border:0; border-left:1px solid #3d6652; background:transparent; color:#bdd2c4; font:inherit; font-size:17px; line-height:1; cursor:pointer; }
                .category-tag-select input#category-search { display:inline-block; width:min(100%,240px); min-width:150px; min-height:34px; padding:4px 5px; border:0; box-shadow:none; background:transparent; }
                .category-tag-options { position:absolute; z-index:20; top:calc(100% + 5px); right:0; left:0; max-height:240px; overflow:auto; padding:5px; border:1px solid #394b41; border-radius:8px; background:#151f1a; box-shadow:0 14px 35px #0008; }
                .category-tag-options[hidden] { display:none; }
                .category-tag-option { display:flex; align-items:center; justify-content:space-between; width:100%; padding:9px 10px; border:0; border-radius:6px; background:transparent; color:#dbe5df; text-align:left; font:inherit; font-size:13px; cursor:pointer; }
                .category-tag-option:hover, .category-tag-option:focus-visible { outline:0; background:#203128; }
                .category-tag-option[aria-selected="true"]::after { content:"✓"; color:#8db9a0; }
                .category-tag-empty { margin:0; padding:10px; color:#9aa8a0; font-size:12px; }
            </style>
            <script>
                (() => {
                    const select = document.getElementById('categories');
                    const widget = document.querySelector('[data-category-multiselect]');
                    if (!select || !widget) return;

                    const input = widget.querySelector('#category-search');
                    const tags = widget.querySelector('[data-selected-tags]');
                    const listbox = widget.querySelector('[role="listbox"]');
                    const options = [...select.options].map((option) => ({ value: option.value, label: option.textContent.trim() }));
                    const selected = new Set([...select.selectedOptions].map((option) => option.value));

                    const render = () => {
                        tags.replaceChildren();
                        options.filter((option) => selected.has(option.value)).forEach((option) => {
                            const tag = document.createElement('span');
                            tag.className = 'category-tag';
                            const label = document.createElement('span');
                            label.className = 'category-tag-label';
                            label.textContent = option.label;
                            const remove = document.createElement('button');
                            remove.type = 'button';
                            remove.className = 'category-tag-remove';
                            remove.textContent = '×';
                            remove.setAttribute('aria-label', `Hapus kategori ${option.label}`);
                            remove.addEventListener('click', () => toggle(option.value));
                            tag.append(label, remove);
                            tags.append(tag);
                        });

                        const matches = options.filter((option) => option.label.toLocaleLowerCase().includes(input.value.trim().toLocaleLowerCase()));
                        listbox.replaceChildren();
                        if (matches.length === 0) {
                            const empty = document.createElement('p');
                            empty.className = 'category-tag-empty';
                            empty.textContent = 'Kategori tidak ditemukan.';
                            listbox.append(empty);
                        }

                        matches.forEach((option) => {
                            const button = document.createElement('button');
                            button.type = 'button';
                            button.className = 'category-tag-option';
                            button.setAttribute('role', 'option');
                            button.setAttribute('aria-selected', selected.has(option.value) ? 'true' : 'false');
                            button.textContent = option.label;
                            button.addEventListener('click', () => toggle(option.value));
                            listbox.append(button);
                        });

                        [...select.options].forEach((option) => { option.selected = selected.has(option.value); });
                    };

                    const toggle = (value) => {
                        if (selected.has(value)) selected.delete(value);
                        else selected.add(value);
                        input.value = '';
                        render();
                        input.focus();
                    };

                    const open = () => {
                        listbox.hidden = false;
                        input.setAttribute('aria-expanded', 'true');
                        render();
                    };

                    const close = () => {
                        listbox.hidden = true;
                        input.setAttribute('aria-expanded', 'false');
                    };

                    input.addEventListener('focus', open);
                    input.addEventListener('click', open);
                    input.addEventListener('input', open);
                    input.addEventListener('keydown', (event) => {
                        if (event.key === 'ArrowDown') {
                            event.preventDefault();
                            open();
                            listbox.querySelector('[role="option"]')?.focus();
                        } else if (event.key === 'Enter' && !listbox.hidden) {
                            event.preventDefault();
                            listbox.querySelector('[role="option"]')?.click();
                        } else if (event.key === 'Backspace' && input.value === '' && selected.size > 0) {
                            toggle([...selected].at(-1));
                        } else if (event.key === 'Escape') {
                            close();
                        }
                    });

                    listbox.addEventListener('keydown', (event) => {
                        const items = [...listbox.querySelectorAll('[role="option"]')];
                        const current = items.indexOf(document.activeElement);
                        if (event.key === 'ArrowDown' && items.length) {
                            event.preventDefault();
                            items[(current + 1) % items.length].focus();
                        } else if (event.key === 'ArrowUp') {
                            event.preventDefault();
                            if (current <= 0) input.focus();
                            else items[current - 1].focus();
                        } else if (event.key === 'Escape') {
                            close();
                            input.focus();
                        }
                    });

                    document.addEventListener('pointerdown', (event) => {
                        if (!widget.contains(event.target)) close();
                    });

                    select.hidden = true;
                    widget.hidden = false;
                    render();
                })();
            </script>
        @else
            <p class="muted" style="margin:5px 0 0">Kategori opsional. Anda tidak memiliki permission untuk mengubah relasi kategori produk.</p>
        @endcan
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
