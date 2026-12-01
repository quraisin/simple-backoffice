@extends('layouts.admin')

@section('title', 'Cart Audit Logs')

@section('content')
    <div class="page-head"><div><p class="eyebrow">Cart Management</p><h1>Audit Logs</h1><p class="muted">Riwayat pembuatan cart dan perubahan item.</p></div><a class="button" href="{{ route('carts.index') }}">Kembali ke carts</a></div>
    <section class="panel">
        <form class="toolbar" method="GET" action="{{ route('carts.audit') }}"><div class="field"><label for="search">Cari cart, customer, produk, atau event</label><input id="search" name="search" value="{{ $search }}" placeholder="ID cart, nama, produk, atau event"></div><button class="button" type="submit">Cari</button><a class="button" href="{{ route('carts.audit') }}">Reset</a></form>
    </section>
    <section class="panel">
        <div class="table-wrap"><table><thead><tr><th>Waktu</th><th>Cart</th><th>Event</th><th>Pelaku</th><th>Metadata</th></tr></thead><tbody>
            @forelse ($audits as $audit)
                <tr><td>{{ $audit->created_at->format('d M Y H:i') }}</td><td>@if($audit->cart)<a class="button" href="{{ route('carts.show', $audit->cart) }}">#{{ $audit->cart_reference }}</a>@else#{{ $audit->cart_reference }}<br><span class="muted">Cart telah dihapus</span>@endif</td><td>{{ $audit->event }}</td><td>{{ $audit->actor?->email ?? 'System' }}</td><td><details><summary>Lihat</summary><pre style="max-width:420px;overflow:auto;white-space:pre-wrap;color:#8A8DA6;font-size:11px">{{ json_encode($audit->metadata, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre></details></td></tr>
            @empty <tr><td colspan="5" class="muted">Belum ada audit cart.</td></tr> @endforelse
        </tbody></table></div>
        <div class="pagination"><span>Menampilkan {{ $audits->firstItem() ?? 0 }}–{{ $audits->lastItem() ?? 0 }} dari {{ $audits->total() }} event</span><div class="actions">@if ($audits->previousPageUrl())<a class="button" href="{{ $audits->previousPageUrl() }}">Sebelumnya</a>@endif @if ($audits->nextPageUrl())<a class="button" href="{{ $audits->nextPageUrl() }}">Berikutnya</a>@endif</div></div>
    </section>
@endsection
