@extends('layouts.admin')

@section('title', 'Carts')

@section('content')
    <div class="page-head">
        <div><p class="eyebrow">Sales</p><h1>Cart Management</h1><p class="muted">Cart yang dibuat admin untuk customer.</p></div>
        <div class="actions">@can('carts.view') <a class="button" href="{{ route('carts.audit') }}">Audit Logs</a> @endcan @can('carts.create') <a class="button primary" href="{{ route('carts.create') }}">Add to Cart</a> @endcan</div>
    </div>

    <section class="panel">
        <form class="toolbar" method="GET" action="{{ route('carts.index') }}">
            <div class="field"><label for="search">Cari customer</label><input id="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Nama, email, atau nomor telepon"></div>
            <div class="field compact"><label for="status">Status</label><select id="status" name="status"><option value="">Semua status</option><option value="active" @selected(($filters['status'] ?? '') === 'active')>Active</option><option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>Inactive</option></select></div>
            <button class="button" type="submit">Terapkan</button><a class="button" href="{{ route('carts.index') }}">Reset</a>
        </form>
    </section>

    <section class="panel">
        <div class="table-wrap"><table>
            <thead><tr><th>Cart</th><th>Customer</th><th>Item</th><th>Status</th><th>Dibuat</th><th>Aksi</th></tr></thead>
            <tbody>
                @forelse ($carts as $cart)
                    <tr>
                        <td>#{{ $cart->id }}</td><td><strong>{{ $cart->customer->name }}</strong><br><span class="muted">{{ $cart->customer->email }}</span></td>
                        <td>{{ $cart->items_count }}</td><td><span class="badge {{ $cart->status === 'active' ? 'active' : 'inactive' }}">{{ ucfirst($cart->status) }}</span></td>
                        <td>{{ $cart->created_at->format('d M Y H:i') }}</td><td><a class="button" href="{{ route('carts.show', $cart) }}">Detail</a></td>
                    </tr>
                @empty <tr><td colspan="6" class="muted">Belum ada cart yang cocok.</td></tr> @endforelse
            </tbody>
        </table></div>
        <div class="pagination"><span>Menampilkan {{ $carts->firstItem() ?? 0 }}–{{ $carts->lastItem() ?? 0 }} dari {{ $carts->total() }} cart</span><div class="actions">@if ($carts->previousPageUrl())<a class="button" href="{{ $carts->previousPageUrl() }}">Sebelumnya</a>@endif @if ($carts->nextPageUrl())<a class="button" href="{{ $carts->nextPageUrl() }}">Berikutnya</a>@endif</div></div>
    </section>
@endsection
