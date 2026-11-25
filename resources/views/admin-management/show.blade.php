@extends('layouts.admin')

@section('title', $admin->name)

@section('content')
    <div class="page-head">
        <div><p class="eyebrow">Admin Management / Detail</p><h1>{{ $admin->name }}</h1><p class="muted">{{ $admin->email }}</p></div>
        <div class="actions">
            <a class="button" href="{{ route('admin-management.index') }}">Kembali</a>
            <a class="button primary" href="{{ route('admin-management.edit', $admin) }}">Ubah admin</a>
        </div>
    </div>

    <section class="panel">
        <div class="detail-grid">
            <div><div class="detail-label">Nama</div><div class="detail-value">{{ $admin->name }}</div></div>
            <div><div class="detail-label">Email</div><div class="detail-value">{{ $admin->email }}</div></div>
            <div><div class="detail-label">Status akun</div><div class="detail-value"><span class="badge {{ $admin->is_active ? 'active' : 'inactive' }}">{{ $admin->is_active ? 'Aktif' : 'Nonaktif' }}</span></div></div>
            <div><div class="detail-label">Verifikasi</div><div class="detail-value">{{ $admin->email_verified_at ? 'Terverifikasi '.$admin->email_verified_at->format('d M Y') : 'Belum diverifikasi' }}</div></div>
            <div><div class="detail-label">Role</div><div class="detail-value">{{ $admin->getRoleNames()->implode(', ') ?: '—' }}</div></div>
            <div><div class="detail-label">Dibuat</div><div class="detail-value">{{ $admin->created_at->format('d M Y H:i') }}</div></div>
            <div><div class="detail-label">Login terakhir</div><div class="detail-value">{{ $admin->last_login_at?->format('d M Y H:i') ?? 'Belum pernah login' }}</div></div>
        </div>
    </section>

    <section class="panel">
        <div class="section-head"><div><h2>Permission langsung</h2><p class="muted">Tidak diwariskan dari role.</p></div></div>
        <div class="actions">
            @forelse ($admin->getDirectPermissions() as $permission)
                <span class="badge">{{ $permission->name }}</span>
            @empty
                <span class="muted">Belum ada permission.</span>
            @endforelse
        </div>
    </section>

    <section class="panel">
        <div class="section-head"><div><h2>Tindakan admin</h2><p class="muted">Perubahan penting dicatat dalam audit log.</p></div></div>
        <div class="actions">
            @if (! $admin->email_verified_at)
                <button class="button" type="button" onclick="document.getElementById('verify-modal').hidden = false">Verifikasi admin</button>
            @endif
            @if ($admin->is(auth()->user()))
                <span class="muted">Akun Anda sendiri tidak dapat dinonaktifkan atau dihapus.</span>
            @elseif ($admin->is_active)
                <button class="button danger" type="button" onclick="document.getElementById('deactivate-modal').hidden = false">Nonaktifkan</button>
            @else
                <form method="POST" action="{{ route('admin-management.status', $admin) }}" class="actions">
                    @csrf @method('PATCH')
                    <input type="hidden" name="is_active" value="1">
                    <input type="hidden" name="confirmation" value="YA">
                    <input name="reason" required minlength="5" placeholder="Alasan mengaktifkan" aria-label="Alasan mengaktifkan">
                    <button class="button primary" type="submit" onclick="return confirm('Aktifkan kembali {{ $admin->email }}?')">Aktifkan</button>
                </form>
            @endif
        </div>
    </section>

    <section class="panel">
        <div class="section-head"><div><h2>Ubah password admin</h2><p class="muted">Password baru ditentukan oleh super-admin.</p></div></div>
        <form method="POST" action="{{ route('admin-management.password.update', $admin) }}">
            @csrf @method('PUT')
            <div class="grid">
                <div class="field"><label for="password">Password baru</label><input id="password" name="password" type="password" minlength="8" autocomplete="new-password" required></div>
                <div class="field"><label for="password_confirmation">Konfirmasi password</label><input id="password_confirmation" name="password_confirmation" type="password" minlength="8" autocomplete="new-password" required></div>
            </div>
            <div class="field"><label for="password_reason">Alasan perubahan</label><input id="password_reason" name="reason" minlength="5" maxlength="1000" required></div>
            <button class="button" type="submit" onclick="return confirm('Perbarui password untuk {{ $admin->email }}?')">Perbarui password</button>
        </form>
    </section>

    @if (! $admin->is(auth()->user()))
        <section class="panel">
            <div class="section-head"><div><h2>Hapus akun</h2><p class="muted">Penghapusan bersifat permanen.</p></div></div>
            <button class="button danger" type="button" onclick="document.getElementById('delete-modal').hidden = false">Hapus admin</button>
        </section>
    @endif

    <section class="panel">
        <div class="section-head"><div><h2>Audit log</h2><p class="muted">Riwayat perubahan akun ini.</p></div></div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Waktu</th><th>Aksi</th><th>Pelaku</th><th>Alasan</th></tr></thead>
                <tbody>
                    @forelse ($audits as $entry)
                        <tr><td>{{ $entry->created_at->format('d M Y H:i') }}</td><td>{{ $entry->event }}</td><td>{{ $entry->actor?->email ?? 'Akun terhapus' }}</td><td>{{ $entry->reason ?: '—' }}</td></tr>
                    @empty
                        <tr><td colspan="4" class="muted">Belum ada catatan audit.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination"><span>Halaman {{ $audits->currentPage() }} dari {{ max(1, $audits->lastPage()) }}</span><div class="actions">@if ($audits->previousPageUrl())<a class="button" href="{{ $audits->previousPageUrl() }}">Sebelumnya</a>@endif @if ($audits->nextPageUrl())<a class="button" href="{{ $audits->nextPageUrl() }}">Berikutnya</a>@endif</div></div>
    </section>

    @if ($admin->is_active && ! $admin->is(auth()->user()))
        <div class="modal-backdrop" id="deactivate-modal" hidden>
            <section class="modal" role="dialog" aria-modal="true" aria-labelledby="deactivate-title">
                <h2 id="deactivate-title">Nonaktifkan admin</h2>
                <p>Admin: <strong>{{ $admin->name }}</strong> ({{ $admin->email }})</p>
                <p>Apakah anda yakin ingin melakukan penonaktifan?</p>
                <form method="POST" action="{{ route('admin-management.status', $admin) }}">
                    @csrf @method('PATCH')
                    <input type="hidden" name="is_active" value="0">
                    <input type="hidden" name="confirmation" value="YA">
                    <div class="field"><label for="deactivation_reason">Alasan penonaktifan</label><textarea id="deactivation_reason" name="reason" required minlength="5" maxlength="1000"></textarea></div>
                    <div class="actions"><button class="button danger" type="submit">Nonaktifkan admin</button><button class="button" type="button" onclick="document.getElementById('deactivate-modal').hidden = true">Batal</button></div>
                </form>
            </section>
        </div>
    @endif

    @if (! $admin->email_verified_at)
        <div class="modal-backdrop" id="verify-modal" hidden>
            <section class="modal" role="dialog" aria-modal="true" aria-labelledby="verify-title">
                <h2 id="verify-title">Verifikasi admin</h2>
                <p>Verifikasi akun <strong>{{ $admin->name }}</strong> ({{ $admin->email }}) secara manual. Tidak ada email yang dikirim.</p>
                <form method="POST" action="{{ route('admin-management.verify', $admin) }}">
                    @csrf
                    <input type="hidden" name="confirmation" value="YA">
                    <div class="field"><label for="verify_reason">Alasan verifikasi</label><textarea id="verify_reason" name="reason" required minlength="5" maxlength="1000"></textarea></div>
                    <div class="actions"><button class="button primary" type="submit">Verifikasi admin</button><button class="button" type="button" onclick="document.getElementById('verify-modal').hidden = true">Batal</button></div>
                </form>
            </section>
        </div>
    @endif

    @if (! $admin->is(auth()->user()))
        <div class="modal-backdrop" id="delete-modal" hidden>
            <section class="modal" role="dialog" aria-modal="true" aria-labelledby="delete-title">
                <h2 id="delete-title">Hapus admin secara permanen</h2>
                <p>Admin: <strong>{{ $admin->name }}</strong> ({{ $admin->email }})</p>
                <form method="POST" action="{{ route('admin-management.destroy', $admin) }}">
                    @csrf @method('DELETE')
                    <div class="field"><label for="delete_reason">Alasan penghapusan</label><textarea id="delete_reason" name="reason" required minlength="5" maxlength="1000"></textarea></div>
                    <div class="field"><label for="delete_confirmation">Ketik HAPUS untuk konfirmasi</label><input id="delete_confirmation" name="confirmation" required autocomplete="off"></div>
                    <div class="actions"><button class="button danger" type="submit">Hapus admin</button><button class="button" type="button" onclick="document.getElementById('delete-modal').hidden = true">Batal</button></div>
                </form>
            </section>
        </div>
    @endif
@endsection
