@extends('layouts.admin')

@section('title', 'Audit kategori')

@section('content')
    <div class="page-head"><div><p class="eyebrow">Product Category Management</p><h1>Audit kategori</h1><p class="muted">Riwayat create, update, relasi parent, dan penghapusan.</p></div><a class="button" href="{{ route('product-categories.index') }}">Kembali</a></div>
    <section class="panel">
        <form class="toolbar" method="GET"><div class="field"><label for="search">Cari event atau kategori</label><input id="search" name="search" value="{{ $search }}"></div><button class="button" type="submit">Cari</button></form>
    </section>
    <section class="panel">
        <div class="table-wrap"><table><thead><tr><th>Waktu</th><th>Kategori</th><th>Event</th><th>Pelaku</th><th>Metadata</th></tr></thead><tbody>
            @forelse ($audits as $audit)
                <tr><td>{{ $audit->created_at->format('d M Y H:i') }}</td><td>{{ $audit->category?->name ?? 'Kategori tidak tersedia' }}</td><td>{{ $audit->event }}</td><td>{{ $audit->actor?->email ?? 'System' }}</td><td><details><summary>Lihat</summary><pre style="max-width:380px;overflow:auto;white-space:pre-wrap;color:#9aa8a0;font-size:11px">{{ json_encode($audit->metadata, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre></details></td></tr>
            @empty
                <tr><td colspan="5" class="muted">Belum ada audit kategori.</td></tr>
            @endforelse
        </tbody></table></div>
        <div class="pagination"><span>Menampilkan {{ $audits->firstItem() ?? 0 }}–{{ $audits->lastItem() ?? 0 }} dari {{ $audits->total() }} event</span><div class="actions">@if ($audits->previousPageUrl())<a class="button" href="{{ $audits->previousPageUrl() }}">Sebelumnya</a>@endif @if ($audits->nextPageUrl())<a class="button" href="{{ $audits->nextPageUrl() }}">Berikutnya</a>@endif</div></div>
    </section>
@endsection
