@extends('layouts.admin')

@section('title', 'Cart #'.$cart->id)

@section('content')
    <div class="page-head">
        <div><p class="eyebrow">Cart Management / Detail</p><h1>Cart #{{ $cart->id }}</h1><p class="muted">Status: <span class="badge {{ $cart->status === 'active' ? 'active' : 'inactive' }}">{{ ucfirst($cart->status) }}</span></p></div>
        <div class="actions"><a class="button" href="{{ route('carts.index') }}">Kembali</a>
            @if ($cart->isActive()) @can('carts.create') <a class="button primary" href="{{ route('carts.items.create', $cart) }}">Add to Cart</a> @endcan @endif
            @if ($cart->isActive()) @can('orders.create')<form method="POST" action="{{ route('carts.checkout', $cart) }}" onsubmit="return confirm('Proses checkout untuk cart ini? Stok akan dikurangi dan cart menjadi inactive.')">@csrf<button class="button primary" type="submit">Checkout</button></form>@else<button class="button" type="button" disabled title="Anda tidak memiliki permission checkout">Checkout</button>@endcan @else<button class="button" type="button" disabled>Cart sudah checkout</button>@endif
        </div>
    </div>

    <section class="panel">
        <div class="detail-grid">
            <div><div class="detail-label">Customer</div><div class="detail-value">{{ $cart->customer->name }}</div></div>
            <div><div class="detail-label">Email</div><div class="detail-value">{{ $cart->customer->email }}</div></div>
            <div><div class="detail-label">Nomor telepon</div><div class="detail-value">{{ $cart->customer->phone_number }}</div></div>
            <div><div class="detail-label">Dibuat</div><div class="detail-value">{{ $cart->created_at->format('d M Y H:i') }}</div></div>
            <div><div class="detail-label">Diperbarui</div><div class="detail-value">{{ $cart->updated_at->format('d M Y H:i') }}</div></div>
        </div>
    </section>

    <section class="panel">
        <div class="section-head"><div><h2>Produk di cart</h2><p class="muted">Harga mengikuti harga produk terkini. Cart tidak mengurangi stok.</p></div></div>
        <div id="cart-update-error" class="errors" role="alert" hidden></div>
        <div class="table-wrap"><table><thead><tr><th>Produk</th><th>Status produk</th><th>Harga</th><th>Qty</th><th>Subtotal</th><th>Aksi</th></tr></thead><tbody>
            @forelse ($cart->items as $item)
                @php($unavailable = $item->product->status !== 'active' || $item->product->trashed())
                <tr data-cart-item data-update-url="{{ route('carts.items.update', [$cart, $item]) }}" data-unit-price="{{ $item->product->effectivePrice() }}" @if($unavailable) style="background:#14161F;color:#8A8DA6" @endif>
                    <td><strong>{{ $item->product->name }}</strong><br><span class="muted">{{ $item->product->sku }}</span>@if($item->product->trashed())<br><span class="badge inactive">Produk terhapus</span>@endif</td>
                    <td>{{ $item->product->trashed() ? 'Terhapus' : ucfirst($item->product->status) }} @if($unavailable)<br><small>Sebaiknya hapus item ini sebelum checkout.</small>@endif</td>
                    <td>Rp {{ number_format($item->product->effectivePrice(), 0, ',', '.') }}</td>
                    <td>@can('carts.update')<div class="actions" style="flex-wrap:nowrap"><button class="button qty-step" type="button" data-delta="-1" aria-label="Kurangi quantity" @disabled(! $cart->isActive() || $unavailable || $item->quantity <= 1)>−</button><strong data-item-quantity>{{ $item->quantity }}</strong><button class="button qty-step" type="button" data-delta="1" aria-label="Tambah quantity" @disabled(! $cart->isActive() || $unavailable)>+</button></div>@else<strong data-item-quantity>{{ $item->quantity }}</strong>@endcan</td>
                    <td data-item-subtotal>Rp {{ number_format($item->currentSubtotal(), 0, ',', '.') }}</td>
                    <td>@if($cart->isActive()) @can('carts.update') <form method="POST" action="{{ route('carts.items.destroy', [$cart, $item]) }}" onsubmit="return confirm('Hapus {{ $item->product->name }} dari cart?')">@csrf @method('DELETE')<button class="button danger" type="submit">Hapus item</button></form> @endcan @else — @endif</td>
                </tr>
            @empty <tr><td colspan="6" class="muted">Cart belum memiliki produk.</td></tr> @endforelse
        </tbody></table></div>
        <div style="max-width:370px;margin:22px 0 0 auto">
            <div class="actions" style="justify-content:space-between;padding:8px 0"><span>Subtotal semua produk</span><strong id="cart-subtotal" data-value="{{ $subtotal }}">Rp {{ number_format($subtotal, 0, ',', '.') }}</strong></div>
            <div class="actions" style="justify-content:space-between;padding:8px 0"><span>Pajak (11%)</span><strong id="cart-tax" data-value="{{ $tax }}">Rp {{ number_format($tax, 0, ',', '.') }}</strong></div>
            <div class="actions" style="justify-content:space-between;padding:13px 0;border-top:1px solid #2A2E3D;font-size:16px"><strong>Grand total</strong><strong id="cart-grand-total" data-value="{{ $grandTotal }}">Rp {{ number_format($grandTotal, 0, ',', '.') }}</strong></div>
        </div>
    </section>

    @can('carts.delete')
        <section class="panel"><div class="section-head"><div><h2>Hapus cart</h2><p class="muted">Cart dan seluruh itemnya akan dihapus permanen.</p></div><form method="POST" action="{{ route('carts.destroy', $cart) }}" onsubmit="return confirm('Hapus cart #{{ $cart->id }} dan semua itemnya secara permanen?')">@csrf @method('DELETE')<button class="button danger" type="submit">Hapus cart permanen</button></form></div></section>
    @endcan

    <section class="panel">
        <div class="section-head"><div><h2>Audit Logs</h2><p class="muted">Riwayat perubahan pada cart ini.</p></div><a class="button" href="{{ route('carts.audit', ['search' => $cart->id]) }}">Semua Audit Logs</a></div>
        <div class="table-wrap"><table><thead><tr><th>Waktu</th><th>Event</th><th>Pelaku</th><th>Detail</th></tr></thead><tbody>
            @forelse ($audits as $audit)
                <tr><td>{{ $audit->created_at->format('d M Y H:i') }}</td><td>{{ $audit->event }}</td><td>{{ $audit->actor?->email ?? 'System' }}</td><td><details><summary>Lihat</summary><pre style="max-width:380px;overflow:auto;white-space:pre-wrap;color:#8A8DA6;font-size:11px">{{ json_encode($audit->metadata, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre></details></td></tr>
            @empty <tr><td colspan="4" class="muted">Belum ada audit untuk cart ini.</td></tr> @endforelse
        </tbody></table></div>
        <div class="pagination"><span>Halaman {{ $audits->currentPage() }} dari {{ max(1, $audits->lastPage()) }}</span><div class="actions">@if ($audits->previousPageUrl())<a class="button" href="{{ $audits->previousPageUrl() }}">Sebelumnya</a>@endif @if ($audits->nextPageUrl())<a class="button" href="{{ $audits->nextPageUrl() }}">Berikutnya</a>@endif</div></div>
    </section>
    @if ($cart->isActive())
        <script>
            (() => {
                const formatter = new Intl.NumberFormat('id-ID');
                const errorBox = document.getElementById('cart-update-error');
                const csrf = document.querySelector('meta[name="csrf-token"]');

                const recalculate = () => {
                    let subtotal = 0;
                    document.querySelectorAll('[data-cart-item]').forEach((row) => {
                        const rowSubtotal = Number(row.dataset.unitPrice) * Number(row.querySelector('[data-item-quantity]').textContent);
                        subtotal += rowSubtotal;
                        row.querySelector('[data-item-subtotal]').textContent = `Rp ${formatter.format(rowSubtotal)}`;
                    });
                    const tax = Math.round(subtotal * 0.11);
                    document.querySelector('#cart-subtotal').textContent = `Rp ${formatter.format(subtotal)}`;
                    document.querySelector('#cart-tax').textContent = `Rp ${formatter.format(tax)}`;
                    document.querySelector('#cart-grand-total').textContent = `Rp ${formatter.format(subtotal + tax)}`;
                };

                document.querySelectorAll('.qty-step').forEach((button) => button.addEventListener('click', async () => {
                    const row = button.closest('[data-cart-item]');
                    const quantityLabel = row.querySelector('[data-item-quantity]');
                    const oldQuantity = Number(quantityLabel.textContent);
                    const nextQuantity = oldQuantity + Number(button.dataset.delta);
                    if (nextQuantity < 1) return;

                    const buttons = row.querySelectorAll('.qty-step');
                    buttons.forEach((control) => control.disabled = true);
                    errorBox.hidden = true;
                    quantityLabel.textContent = nextQuantity;
                    recalculate();

                    try {
                        const response = await fetch(row.dataset.updateUrl, {
                            method: 'PATCH',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': csrf.content,
                            },
                            body: JSON.stringify({ quantity: nextQuantity }),
                        });
                        const result = await response.json();
                        if (!response.ok) throw new Error(result.message || Object.values(result.errors || {}).flat()[0] || 'Quantity gagal diperbarui.');
                        quantityLabel.textContent = result.quantity;
                    } catch (error) {
                        quantityLabel.textContent = oldQuantity;
                        errorBox.textContent = error.message;
                        errorBox.hidden = false;
                    } finally {
                        buttons.forEach((control) => control.disabled = false);
                        const current = Number(quantityLabel.textContent);
                        row.querySelector('[data-delta="-1"]').disabled = current <= 1;
                        recalculate();
                    }
                }));
            })();
        </script>
    @endif
@endsection
