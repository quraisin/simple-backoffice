<form method="POST" action="{{ $category ? route('product-categories.update', $category) : route('product-categories.store') }}">
    @csrf
    @if ($category) @method('PUT') @endif

    <section class="panel">
        <h2>Informasi kategori</h2>
        <div class="grid" style="margin-top:18px">
            <div class="field">
                <label for="name">Nama kategori</label>
                <input id="name" name="name" value="{{ old('name', $category?->name) }}" maxlength="255" required oninput="if (!document.getElementById('slug').dataset.edited) document.getElementById('slug').value = this.value.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '')">
            </div>
            <div class="field">
                <label for="slug">Slug / permalink</label>
                <input id="slug" name="slug" value="{{ old('slug', $category?->slug) }}" maxlength="255" placeholder="Dibuat otomatis dari nama" oninput="this.dataset.edited = '1'">
                <small>Harus unik. Kosongkan untuk membuat slug dari nama kategori.</small>
            </div>
            <div class="field">
                <label for="parent_id">Kategori induk (opsional)</label>
                @if ($category?->children()->withTrashed()->exists())
                    <input type="hidden" name="parent_id" value="">
                    <input id="parent_id" value="Kategori root dengan child" disabled>
                @else
                    <select id="parent_id" name="parent_id">
                        <option value="">Tidak memiliki induk (kategori parent)</option>
                        @foreach ($parents as $parent)
                            <option value="{{ $parent->id }}" @selected((string) old('parent_id', $category?->parent_id) === (string) $parent->id)>{{ $parent->name }}</option>
                        @endforeach
                    </select>
                @endif
                <small>Struktur hanya satu tingkat. Kategori yang sudah memiliki child tidak dapat dipindahkan menjadi child.</small>
            </div>
        </div>
    </section>

    <div class="actions" style="margin-top:18px">
        <button class="button primary" type="submit">{{ $category ? 'Simpan perubahan' : 'Buat kategori' }}</button>
        <a class="button" href="{{ $category ? route('product-categories.show', $category) : route('product-categories.index') }}">Batal</a>
    </div>
</form>
