@extends('layouts.admin')

@section('title', 'Audit log')

@section('content')
    <div class="page-head">
        <div><p class="eyebrow">Admin Management</p><h1>Audit log</h1><p class="muted">Catatan perubahan akun, status, password, role, dan permission.</p></div>
        <a class="button" href="{{ route('admin-management.index') }}">Kembali ke admin</a>
    </div>

    <section class="panel">
        <form class="toolbar" method="GET" action="{{ route('admin-management.audit') }}">
            <div class="field"><label for="search">Cari pelaku atau admin</label><input id="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Nama atau email"></div>
            <div class="field compact"><label for="event">Jenis aksi</label><input id="event" name="event" value="{{ $filters['event'] ?? '' }}" placeholder="Contoh: admin.deactivated"></div>
            <button class="button" type="submit">Cari</button>
            <a class="button" href="{{ route('admin-management.audit') }}">Reset</a>
        </form>
    </section>

    <section class="panel">
        <div class="table-wrap">
            <table>
                <thead><tr><th>Waktu</th><th>Aksi</th><th>Pelaku</th><th>Admin terkait</th><th>Alasan</th><th>Detail</th></tr></thead>
                <tbody>
                    @forelse ($audits as $entry)
                        <tr>
                            <td>{{ $entry->created_at->format('d M Y H:i') }}</td>
                            <td>{{ $entry->event }}</td>
                            <td>{{ $entry->actor?->email ?? 'Akun terhapus' }}</td>
                            <td>{{ $entry->target?->email ?? ($entry->metadata['email'] ?? $entry->metadata['target_email'] ?? '—') }}</td>
                            <td>{{ $entry->reason ?: '—' }}</td>
                            <td><details><summary>Lihat</summary><pre style="max-width: 260px; overflow: auto; white-space: pre-wrap; color: #8A8DA6; font-size: 11px">{{ json_encode($entry->metadata, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre></details></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="muted">Belum ada catatan audit.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination"><span>{{ $audits->total() }} catatan audit</span><div class="actions">@if ($audits->previousPageUrl())<a class="button" href="{{ $audits->previousPageUrl() }}">Sebelumnya</a>@endif @if ($audits->nextPageUrl())<a class="button" href="{{ $audits->nextPageUrl() }}">Berikutnya</a>@endif</div></div>
    </section>
@endsection
