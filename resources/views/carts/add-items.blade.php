@extends('layouts.admin')

@section('title', $cart ? 'Add to Cart' : 'Create Cart')

@section('content')
    <div class="page-head">
        <div><p class="eyebrow">Cart Management</p><h1>{{ $cart ? 'Add to Cart #'.$cart->id : 'Add to Cart' }}</h1><p class="muted">Pilih customer dan produk untuk membuat atau melengkapi cart.</p></div>
        <a class="button" href="{{ $cart ? route('carts.show', $cart) : route('carts.index') }}">Kembali</a>
    </div>
    <section class="panel">
        <form method="POST" action="{{ $cart ? route('carts.items.store', $cart) : route('carts.store') }}">
            @csrf
            @if (! $cart)
                <div class="field">
                    <label for="customer-search">Cari dan pilih customer</label>
                    <input id="customer-search" type="search" placeholder="Ketik nama atau email customer" autocomplete="off">
                    <select id="customer_id" name="customer_id" required size="5" style="margin-top:8px">
                        <option value="">Pilih customer</option>
                        @foreach ($customers as $customer)
                            <option value="{{ $customer->id }}" data-name="{{ $customer->name }}" data-email="{{ $customer->email }}" data-phone="{{ $customer->phone_number }}" @selected(old('customer_id') == $customer->id)>{{ $customer->name }} — {{ $customer->email }}</option>
                        @endforeach
                    </select>
                    <small>Customer yang dipilih ditampilkan dengan detail di bawah.</small>
                </div>
                <div id="customer-details" class="detail-grid" style="margin:0 0 22px" hidden>
                    <div><div class="detail-label">Nama</div><div class="detail-value" data-customer-name>—</div></div>
                    <div><div class="detail-label">Email</div><div class="detail-value" data-customer-email>—</div></div>
                    <div><div class="detail-label">Nomor telepon</div><div class="detail-value" data-customer-phone>—</div></div>
                </div>
            @else
                <div class="flash" style="margin-bottom:20px"><strong>{{ $cart->customer->name }}</strong> · {{ $cart->customer->email }} · {{ $cart->customer->phone_number }}</div>
            @endif
            <div class="field">
                <label for="product_id">Produk aktif dan tersedia</label>
                <select id="product_id" name="product_id" required>
                    <option value="">Pilih produk</option>
                    @foreach ($products as $product)
                        <option value="{{ $product->id }}" @selected(old('product_id') == $product->id)>{{ $product->name }} · {{ $product->sku }} · Rp {{ number_format($product->effectivePrice(), 0, ',', '.') }} · stok {{ $product->stock }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field"><label for="quantity">Quantity</label><input id="quantity" name="quantity" type="number" min="1" step="1" value="{{ old('quantity', 1) }}" required><small>Quantity total produk di cart tidak boleh melebihi stok yang tersedia.</small></div>
            @if ($products->isEmpty()) <p class="muted">Tidak ada produk aktif dengan stok tersedia.</p> @endif
            <div class="actions"><button class="button primary" type="submit" @disabled($products->isEmpty())>{{ $cart ? 'Tambahkan produk' : 'Buat cart dan tambahkan produk' }}</button></div>
        </form>
    </section>
    @unless ($cart)
        <script>
            (() => {
                const search = document.getElementById('customer-search');
                const select = document.getElementById('customer_id');
                const details = document.getElementById('customer-details');
                const updateDetails = () => {
                    const option = select.selectedOptions[0];
                    const chosen = option && option.value;
                    details.hidden = !chosen;
                    if (!chosen) return;
                    details.querySelector('[data-customer-name]').textContent = option.dataset.name;
                    details.querySelector('[data-customer-email]').textContent = option.dataset.email;
                    details.querySelector('[data-customer-phone]').textContent = option.dataset.phone;
                };
                search.addEventListener('input', () => {
                    const term = search.value.toLocaleLowerCase();
                    [...select.options].forEach((option, index) => {
                        if (index === 0) return;
                        option.hidden = !option.text.toLocaleLowerCase().includes(term);
                    });
                });
                select.addEventListener('change', updateDetails);
                updateDetails();
            })();
        </script>
    @endunless
@endsection
