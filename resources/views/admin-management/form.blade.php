<form method="POST" action="{{ $admin ? route('admin-management.update', $admin) : route('admin-management.store') }}">
    @csrf
    @if ($admin) @method('PUT') @endif

    <div class="panel">
        <div class="grid">
            <div class="field">
                <label for="name">Nama</label>
                <input id="name" name="name" value="{{ old('name', $admin?->name) }}" maxlength="255" required>
            </div>
            <div class="field">
                <label for="email">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email', $admin?->email) }}" maxlength="255" required>
            </div>
            @unless ($admin)
                <div class="field">
                    <label for="password">Password awal</label>
                    <input id="password" name="password" type="password" minlength="8" autocomplete="new-password" required>
                </div>
                <div class="field">
                    <label for="password_confirmation">Konfirmasi password</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" minlength="8" autocomplete="new-password" required>
                </div>
            @endunless
            <div class="field">
                <label for="role">Role</label>
                <select id="role" name="role" required>
                    @foreach ($roles as $role)
                        <option value="{{ $role->name }}" @selected(old('role', $admin?->getRoleNames()->first() ?? 'admin') === $role->name)>{{ $role->name }}</option>
                    @endforeach
                </select>
                <small>Role assignment hanya dapat dikelola oleh super-admin.</small>
            </div>
        </div>
    </div>

    <section class="panel">
        <div class="section-head">
            <div>
                <h2>Permission langsung</h2>
                <p class="muted">Permission diberikan ke user; role tidak mewariskan permission.</p>
            </div>
        </div>
        @php($checkedPermissions = old('permissions', $selectedPermissions))
        @foreach ($permissionGroups as $group => $permissions)
            <div class="permission-group">
                <h3>{{ $group }}</h3>
                <div class="check-group">
                    @foreach ($permissions as $name => $label)
                        <label class="check">
                            <input type="checkbox" name="permissions[]" value="{{ $name }}" @checked(in_array($name, $checkedPermissions, true))>
                            <span>{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
            </div>
        @endforeach
    </section>

    <div class="actions" style="margin-top: 18px">
        <button class="button primary" type="submit">{{ $admin ? 'Simpan perubahan' : 'Buat admin' }}</button>
        <a class="button" href="{{ $admin ? route('admin-management.show', $admin) : route('admin-management.index') }}">Batal</a>
    </div>
</form>
