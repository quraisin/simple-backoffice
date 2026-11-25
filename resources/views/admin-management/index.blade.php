@extends('layouts.admin')

@section('title', 'Admin Management')

@section('content')
    <div class="page-head">
        <div>
            <p class="eyebrow">Workspace access</p>
            <h1>Admin Management</h1>
            <p class="muted">Kelola akun, status, verifikasi, role, dan permission admin.</p>
        </div>
        <div class="actions">
            <a class="button" href="{{ route('admin-management.audit') }}">Audit log</a>
            <a class="button primary" href="{{ route('admin-management.create') }}">Tambah admin</a>
        </div>
    </div>

    <section class="panel">
        <form class="toolbar" method="GET" action="{{ route('admin-management.index') }}">
            <div class="field">
                <label for="search">Cari nama atau email</label>
                <input id="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Contoh: admin@perusahaan.com">
            </div>
            <div class="field compact">
                <label for="status">Status</label>
                <select id="status" name="status">
                    <option value="">Semua status</option>
                    <option value="active" @selected(($filters['status'] ?? '') === 'active')>Aktif</option>
                    <option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>Nonaktif</option>
                </select>
            </div>
            <input type="hidden" name="sort" value="{{ $filters['sort'] ?? 'created_at' }}">
            <input type="hidden" name="direction" value="{{ $filters['direction'] ?? 'desc' }}">
            <button class="button" type="submit">Terapkan</button>
            <a class="button" href="{{ route('admin-management.index') }}">Reset</a>
        </form>
    </section>

    <section class="panel">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th><a href="{{ route('admin-management.index', array_merge($filters, ['sort' => 'name', 'direction' => ($filters['direction'] ?? 'desc') === 'asc' ? 'desc' : 'asc'])) }}">Nama</a></th>
                        <th><a href="{{ route('admin-management.index', array_merge($filters, ['sort' => 'email', 'direction' => ($filters['direction'] ?? 'desc') === 'asc' ? 'desc' : 'asc'])) }}">Email</a></th>
                        <th>Role</th>
                        <th><a href="{{ route('admin-management.index', array_merge($filters, ['sort' => 'is_active', 'direction' => ($filters['direction'] ?? 'desc') === 'asc' ? 'desc' : 'asc'])) }}">Status</a></th>
                        <th><a href="{{ route('admin-management.index', array_merge($filters, ['sort' => 'created_at', 'direction' => ($filters['direction'] ?? 'desc') === 'asc' ? 'desc' : 'asc'])) }}">Dibuat</a></th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($admins as $admin)
                        <tr>
                            <td>{{ $admin->name }}</td>
                            <td>{{ $admin->email }}</td>
                            <td>{{ $admin->getRoleNames()->implode(', ') }}</td>
                            <td><span class="badge {{ $admin->is_active ? 'active' : 'inactive' }}">{{ $admin->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                            <td>{{ $admin->created_at->format('d M Y') }}</td>
                            <td><button class="button" type="button" onclick="window.location.assign('{{ route('admin-management.show', $admin) }}')">Detail</button></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="muted">Belum ada admin yang cocok dengan pencarian.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination">
            <span>Menampilkan {{ $admins->firstItem() ?? 0 }}–{{ $admins->lastItem() ?? 0 }} dari {{ $admins->total() }} admin</span>
            <div class="actions">
                @if ($admins->previousPageUrl()) <a class="button" href="{{ $admins->previousPageUrl() }}">Sebelumnya</a> @endif
                @if ($admins->nextPageUrl()) <a class="button" href="{{ $admins->nextPageUrl() }}">Berikutnya</a> @endif
            </div>
        </div>
    </section>
@endsection
