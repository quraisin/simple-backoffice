@extends('layouts.admin')

@section('title', $customer->name)

@section('content')
    @php($activeTab = request('tab', 'carts'))

    <div class="page-head">
        <div>
            <p class="eyebrow">Customer Management / Detail</p>
            <h1>{{ $customer->name }}</h1>
            <p class="muted">{{ $customer->email }}</p>
        </div>
        <div class="actions">
            <a class="button" href="{{ route('customers.index', ['deleted' => $customer->trashed() ? 'only' : null]) }}">Kembali</a>
            @if (! $customer->trashed())
                @can('customers.update')
                    <a class="button primary" href="{{ route('customers.edit', $customer) }}">Ubah customer</a>
                @endcan
            @endif
        </div>
    </div>

    @if ($customer->trashed())
        <div class="errors">Customer ini sudah dihapus. Cart dan order lama tetap menyimpan snapshot datanya.</div>
    @endif

    <section class="panel">
        <div class="detail-grid">
            <div><div class="detail-label">Nama</div><div class="detail-value">{{ $customer->name }}</div></div>
            <div><div class="detail-label">Email</div><div class="detail-value">{{ $customer->email }}</div></div>
            <div><div class="detail-label">Nomor telepon</div><div class="detail-value">{{ $customer->phone_number }}</div></div>
            <div><div class="detail-label">Dibuat</div><div class="detail-value">{{ $customer->created_at->format('d M Y H:i') }}</div></div>
            <div><div class="detail-label">Diperbarui</div><div class="detail-value">{{ $customer->updated_at->format('d M Y H:i') }}</div></div>
            <div><div class="detail-label">Dihapus</div><div class="detail-value">{{ $customer->deleted_at?->format('d M Y H:i') ?? '—' }}</div></div>
        </div>
    </section>

    @if ($customer->trashed())
        @can('customers.restore')
            <section class="panel">
                <form method="POST" action="{{ route('customers.restore', $customer->id) }}">
                    @csrf
                    @method('PATCH')
                    <button class="button primary">Pulihkan customer</button>
                </form>
            </section>
        @endcan
    @else
        @can('customers.delete')
            <section class="panel">
                <h2>Hapus customer</h2>
                <p class="muted">Customer tidak lagi tersedia untuk cart baru. Data cart, order, dan histori tetap dipertahankan.</p>
                <form method="POST" action="{{ route('customers.destroy', $customer) }}" onsubmit="return confirm('Hapus customer {{ $customer->name }}?')">
                    @csrf
                    @method('DELETE')
                    <button class="button danger">Hapus customer</button>
                </form>
            </section>
        @endcan
    @endif

    <section class="panel">
        <nav class="actions" aria-label="Riwayat customer" style="margin-bottom:18px">
            <a class="button {{ $activeTab === 'carts' ? 'primary' : '' }}" href="{{ route('customers.show', ['customer' => $customer, 'tab' => 'carts']) }}" @if ($activeTab === 'carts') aria-current="page" @endif>Cart</a>
            <a class="button {{ $activeTab === 'orders' ? 'primary' : '' }}" href="{{ route('customers.show', ['customer' => $customer, 'tab' => 'orders']) }}" @if ($activeTab === 'orders') aria-current="page" @endif>Riwayat order</a>
            <a class="button {{ $activeTab === 'audit' ? 'primary' : '' }}" href="{{ route('customers.show', ['customer' => $customer, 'tab' => 'audit']) }}" @if ($activeTab === 'audit') aria-current="page" @endif>Audit</a>
        </nav>

        @if ($activeTab === 'orders')
            <div class="section-head"><div><h2>Riwayat order</h2><p class="muted">Order yang dibuat oleh customer ini, termasuk order yang sudah diarsipkan.</p></div></div>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Nomor</th><th>Tanggal</th><th>Status</th><th>Total</th><th>Aksi</th></tr></thead>
                    <tbody>
                        @forelse ($orders as $order)
                            <tr>
                                <td><strong>{{ $order->number }}</strong></td>
                                <td>{{ $order->created_at->format('d M Y H:i') }}</td>
                                <td><span class="badge {{ $order->status === 'paid' ? 'active' : ($order->status === 'cancelled' ? 'inactive' : '') }}">{{ ucfirst($order->status) }}</span></td>
                                <td>Rp {{ number_format($order->grand_total, 0, ',', '.') }}</td>
                                <td>
                                    @can('orders.view')
                                        <a class="button" href="{{ route('orders.show', $order) }}">Detail order</a>
                                    @else
                                        —
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="muted">Belum ada riwayat order.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="pagination"><span>Halaman {{ $orders->currentPage() }} dari {{ max(1, $orders->lastPage()) }}</span><div class="actions">@if ($orders->previousPageUrl())<a class="button" href="{{ $orders->previousPageUrl() }}">Sebelumnya</a>@endif @if ($orders->nextPageUrl())<a class="button" href="{{ $orders->nextPageUrl() }}">Berikutnya</a>@endif</div></div>
        @elseif ($activeTab === 'audit')
            <h2>Audit customer</h2>
            <div class="table-wrap"><table><thead><tr><th>Waktu</th><th>Event</th><th>Pelaku</th><th>Metadata</th></tr></thead><tbody>
                @forelse ($audits as $audit)
                    <tr><td>{{ $audit->created_at->format('d M Y H:i') }}</td><td>{{ $audit->event }}</td><td>{{ $audit->actor?->email ?? 'System' }}</td><td><details><summary>Lihat</summary><pre style="max-width:380px;overflow:auto;white-space:pre-wrap;color:#9aa8a0;font-size:11px">{{ json_encode($audit->metadata, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre></details></td></tr>
                @empty
                    <tr><td colspan="4" class="muted">Belum ada audit.</td></tr>
                @endforelse
            </tbody></table></div>
            <div class="pagination"><span>Halaman {{ $audits->currentPage() }} dari {{ max(1, $audits->lastPage()) }}</span><div class="actions">@if ($audits->previousPageUrl())<a class="button" href="{{ $audits->previousPageUrl() }}">Sebelumnya</a>@endif @if ($audits->nextPageUrl())<a class="button" href="{{ $audits->nextPageUrl() }}">Berikutnya</a>@endif</div></div>
        @else
            <div class="section-head"><div><h2>Cart customer</h2><p class="muted">Cart lama tetap dapat diakses setelah customer dihapus.</p></div></div>
            <div class="table-wrap"><table><thead><tr><th>ID</th><th>Status</th><th>Item</th><th>Dibuat</th><th>Aksi</th></tr></thead><tbody>
                @forelse ($carts as $cart)
                    <tr><td>#{{ $cart->id }}</td><td>{{ $cart->status }}</td><td>{{ $cart->items_count }}</td><td>{{ $cart->created_at->format('d M Y H:i') }}</td><td><a class="button" href="{{ route('carts.show', $cart) }}">Detail cart</a></td></tr>
                @empty
                    <tr><td colspan="5" class="muted">Belum ada cart.</td></tr>
                @endforelse
            </tbody></table></div>
            <div class="pagination"><span>Halaman {{ $carts->currentPage() }} dari {{ max(1, $carts->lastPage()) }}</span><div class="actions">@if ($carts->previousPageUrl())<a class="button" href="{{ $carts->previousPageUrl() }}">Sebelumnya</a>@endif @if ($carts->nextPageUrl())<a class="button" href="{{ $carts->nextPageUrl() }}">Berikutnya</a>@endif</div></div>
        @endif
    </section>
@endsection
