@extends('layouts.admin')

@section('title', 'Product Audit Log')

@section('content')
    <div class="page-head">
        <div><p class="eyebrow">Product Management</p><h1>Audit log</h1><p class="muted">Riwayat perubahan produk dan stok.</p></div>
        <a class="button" href="{{ route('products.index') }}">Kembali ke produk</a>
    </div>

    <section class="panel">
        <form class="toolbar" method="GET" action="{{ route('products.audit') }}">
            <div class="field"><label for="search">Cari event atau produk</label><input id="search" name="search" value="{{ $search }}"></div>
            <button class="button" type="submit">Cari</button>
            <a class="button" href="{{ route('products.audit') }}">Reset</a>
        </form>
    </section>

    <section class="panel">
        <div class="table-wrap"><table><thead><tr><th>Waktu</th><th>Produk</th><th>Event</th><th>Pelaku</th><th>Metadata</th></tr></thead><tbody>
            @forelse ($audits as $entry)
                <tr>
                    <td>{{ $entry->created_at->format('d M Y H:i') }}</td>
                    <td>{{ $entry->product?->name ?? ($entry->metadata['name'] ?? 'Produk terhapus') }}</td>
                    <td>{{ $entry->event }}</td>
                    <td>{{ $entry->actor?->email ?? 'System' }}</td>
                    <td><details><summary>Lihat</summary><pre style="max-width:380px;overflow:auto;white-space:pre-wrap;color:#9aa8a0;font-size:11px">{{ json_encode($entry->metadata, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre></details></td>
                </tr>
            @empty
                <tr><td colspan="5" class="muted">Belum ada audit.</td></tr>
            @endforelse
        </tbody></table></div>
        <div class="pagination"><span>{{ $audits->total() }} event</span><div class="actions">@if ($audits->previousPageUrl())<a class="button" href="{{ $audits->previousPageUrl() }}">Sebelumnya</a>@endif @if ($audits->nextPageUrl())<a class="button" href="{{ $audits->nextPageUrl() }}">Berikutnya</a>@endif</div></div>
    </section>
@endsection
