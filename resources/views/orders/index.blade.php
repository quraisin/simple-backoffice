@extends('layouts.admin')
@section('title', 'Orders')
@section('content')
    <div class="page-head"><div><p class="eyebrow">Sales</p><h1>Order Management</h1><p class="muted">Order yang telah dibuat dari cart.</p></div><div class="actions"><a class="button" href="{{ route('orders.audit') }}">Audit Logs</a></div></div>
    <section class="panel"><form class="toolbar" method="GET" action="{{ route('orders.index') }}">
        <div class="field"><label for="search">Cari order/customer</label><input id="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Nomor, nama, email, atau telepon"></div>
        <div class="field compact"><label for="status">Status</label><select id="status" name="status"><option value="">Semua status</option>@foreach(['processing','paid','cancelled'] as $status)<option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ ucfirst($status) }}</option>@endforeach</select></div>
        <div class="field compact"><label for="date_from">Dari tanggal</label><input type="date" id="date_from" name="date_from" value="{{ $filters['date_from'] ?? '' }}"></div>
        <div class="field compact"><label for="date_to">Sampai tanggal</label><input type="date" id="date_to" name="date_to" value="{{ $filters['date_to'] ?? '' }}"></div>
        <button class="button" type="submit">Terapkan</button><a class="button" href="{{ route('orders.index') }}">Reset</a>
    </form></section>
    <section class="panel"><div class="table-wrap"><table><thead><tr><th>Nomor</th><th>Customer</th><th>Status</th><th>Total</th><th>Dibuat</th><th>Aksi</th></tr></thead><tbody>
        @forelse($orders as $order)<tr><td><strong>{{ $order->number }}</strong></td><td>{{ $order->customer_name }}<br><span class="muted">{{ $order->customer_email }}</span></td><td><span class="badge {{ $order->status === 'processing' ? 'active' : ($order->status === 'cancelled' ? 'inactive' : '') }}">{{ ucfirst($order->status) }}</span></td><td>Rp {{ number_format($order->grand_total, 0, ',', '.') }}</td><td>{{ $order->created_at->format('d M Y H:i') }}</td><td><a class="button" href="{{ route('orders.show', $order) }}">Detail</a></td></tr>
        @empty<tr><td colspan="6" class="muted">Belum ada order yang cocok.</td></tr>@endforelse
    </tbody></table></div><div class="pagination"><span>Menampilkan {{ $orders->firstItem() ?? 0 }}–{{ $orders->lastItem() ?? 0 }} dari {{ $orders->total() }} order</span><div class="actions">@if($orders->previousPageUrl())<a class="button" href="{{ $orders->previousPageUrl() }}">Sebelumnya</a>@endif @if($orders->nextPageUrl())<a class="button" href="{{ $orders->nextPageUrl() }}">Berikutnya</a>@endif</div></div></section>
@endsection
