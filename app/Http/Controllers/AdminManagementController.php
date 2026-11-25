<?php

namespace App\Http\Controllers;

use App\Models\AdminAudit;
use App\Models\User;
use App\Services\AdminAuditLogger;
use App\Support\PermissionCatalog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class AdminManagementController extends Controller
{
    public function auditIndex(Request $request): View
    {
        $query = AdminAudit::query()->with(['actor', 'target'])->latest();

        if ($event = trim((string) $request->query('event'))) {
            $query->where('event', 'ilike', "%{$event}%");
        }

        if ($search = trim((string) $request->query('search'))) {
            $query->where(function (Builder $query) use ($search) {
                $query->whereHas('actor', fn (Builder $actor) => $actor->where('email', 'ilike', "%{$search}%"))
                    ->orWhereHas('target', fn (Builder $target) => $target->where('email', 'ilike', "%{$search}%"))
                    ->orWhere('metadata->>email', 'ilike', "%{$search}%")
                    ->orWhere('metadata->>name', 'ilike', "%{$search}%");
            });
        }

        return view('admin-management.audit', [
            'audits' => $query->paginate(20)->withQueryString(),
            'filters' => $request->only(['event', 'search']),
        ]);
    }

    public function index(Request $request): View
    {
        $query = User::query()->whereHas('roles', fn (Builder $query) => $query->whereIn('name', ['admin', 'super-admin']));

        if ($search = trim((string) $request->query('search'))) {
            $query->where(fn (Builder $query) => $query
                ->where('name', 'ilike', "%{$search}%")
                ->orWhere('email', 'ilike', "%{$search}%"));
        }

        if ($request->query('status') === 'active') {
            $query->where('is_active', true);
        } elseif ($request->query('status') === 'inactive') {
            $query->where('is_active', false);
        }

        $sort = $request->query('sort', 'created_at');
        $direction = $request->query('direction', 'desc');
        $query->orderBy(
            in_array($sort, ['name', 'email', 'created_at', 'is_active'], true) ? $sort : 'created_at',
            $direction === 'asc' ? 'asc' : 'desc',
        );

        return view('admin-management.index', [
            'admins' => $query->with('roles')->paginate(15)->withQueryString(),
            'filters' => $request->only(['search', 'status', 'sort', 'direction']),
        ]);
    }

    public function create(): View
    {
        return view('admin-management.create', [
            'roles' => Role::whereIn('name', ['admin', 'super-admin'])->orderBy('name')->get(),
            'permissionGroups' => PermissionCatalog::groups(),
            'selectedPermissions' => [],
        ]);
    }

    public function store(Request $request, AdminAuditLogger $audit): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role' => ['required', Rule::in(['admin', 'super-admin'])],
            'permissions' => ['sometimes', 'array'],
            'permissions.*' => ['string', Rule::in(PermissionCatalog::names())],
            'reason' => ['nullable', 'string', 'min:5', 'max:1000'],
        ]);

        $user = DB::transaction(function () use ($data, $audit) {
            PermissionCatalog::ensureExists();

            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'is_active' => true,
            ]);
            $user->syncRoles([$data['role']]);
            $user->syncPermissions($data['permissions'] ?? []);

            $audit->record($user, 'admin.created', $data['reason'] ?? null, [
                'name' => $user->name,
                'email' => $user->email,
                'role' => $data['role'],
                'permissions' => $data['permissions'] ?? [],
            ]);

            return $user;
        });

        return redirect()->route('admin-management.show', $user)->with('status', 'Admin berhasil dibuat.');
    }

    public function show(User $user): View
    {
        $this->ensureManagedAdmin($user);

        return view('admin-management.show', [
            'admin' => $user->load(['roles', 'permissions']),
            'audits' => AdminAudit::query()->where('target_user_id', $user->id)->with('actor')->latest()->paginate(10),
        ]);
    }

    public function edit(User $user): View
    {
        $this->ensureManagedAdmin($user);
        $user->load(['roles', 'permissions']);

        return view('admin-management.edit', [
            'admin' => $user,
            'roles' => Role::whereIn('name', ['admin', 'super-admin'])->orderBy('name')->get(),
            'permissionGroups' => PermissionCatalog::groups(),
            'selectedPermissions' => $user->getDirectPermissions()->pluck('name')->all(),
        ]);
    }

    public function update(Request $request, User $user, AdminAuditLogger $audit): RedirectResponse
    {
        $this->ensureManagedAdmin($user);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', Rule::in(['admin', 'super-admin'])],
            'permissions' => ['sometimes', 'array'],
            'permissions.*' => ['string', Rule::in(PermissionCatalog::names())],
            'reason' => ['nullable', 'string', 'min:5', 'max:1000'],
        ]);

        $previousRole = $user->getRoleNames()->all();
        $previousPermissions = $user->getDirectPermissions()->pluck('name')->all();
        $previousDetails = ['name' => $user->name, 'email' => $user->email];

        if (in_array('super-admin', $previousRole, true) && $data['role'] !== 'super-admin') {
            $this->ensureAnotherActiveSuperAdminExists($user);
        }

        DB::transaction(function () use ($data, $user, $audit, $previousRole, $previousPermissions, $previousDetails) {
            PermissionCatalog::ensureExists();

            $user->update(['name' => $data['name'], 'email' => $data['email']]);
            $user->syncRoles([$data['role']]);
            $user->syncPermissions($data['permissions'] ?? []);

            if ($previousDetails !== ['name' => $user->name, 'email' => $user->email]) {
                $audit->record($user, 'admin.updated', $data['reason'] ?? null, [
                    'before' => $previousDetails,
                    'after' => ['name' => $user->name, 'email' => $user->email],
                ]);
            }

            if ($previousRole !== [$data['role']]) {
                $audit->record($user, 'admin.roles_updated', $data['reason'] ?? null, [
                    'before' => $previousRole,
                    'after' => [$data['role']],
                ]);
            }

            $nextPermissions = $data['permissions'] ?? [];
            sort($previousPermissions);
            sort($nextPermissions);
            if ($previousPermissions !== $nextPermissions) {
                $audit->record($user, 'admin.permissions_updated', $data['reason'] ?? null, [
                    'before' => $previousPermissions,
                    'after' => $nextPermissions,
                ]);
            }
        });

        return redirect()->route('admin-management.show', $user)->with('status', 'Data admin berhasil diperbarui.');
    }

    public function status(Request $request, User $user, AdminAuditLogger $audit): RedirectResponse
    {
        $this->ensureManagedAdmin($user);
        $data = $request->validate([
            'is_active' => ['required', 'boolean'],
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
            'confirmation' => ['required', 'in:YA'],
        ]);

        $activating = (bool) $data['is_active'];
        if (! $activating) {
            abort_if($user->is(auth()->user()), 422, 'Anda tidak dapat menonaktifkan akun sendiri.');
            if ($user->is_active && $user->hasRole('super-admin')) {
                $this->ensureAnotherActiveSuperAdminExists($user);
            }
        }

        if ((bool) $user->is_active === $activating) {
            return back()->with('status', 'Status admin tidak berubah.');
        }

        DB::transaction(function () use ($user, $activating, $data, $audit) {
            $user->update(['is_active' => $activating]);
            $audit->record($user, $activating ? 'admin.activated' : 'admin.deactivated', $data['reason'], [
                'name' => $user->name,
                'email' => $user->email,
                'is_active' => $activating,
            ]);
        });

        return redirect()->route('admin-management.show', $user)->with('status', $activating ? 'Admin berhasil diaktifkan.' : 'Admin berhasil dinonaktifkan.');
    }

    public function verify(Request $request, User $user, AdminAuditLogger $audit): RedirectResponse
    {
        $this->ensureManagedAdmin($user);
        $data = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
            'confirmation' => ['required', 'in:YA'],
        ]);

        if ($user->email_verified_at) {
            return back()->with('status', 'Email admin sudah terverifikasi.');
        }

        $user->forceFill(['email_verified_at' => now()])->save();
        $audit->record($user, 'admin.verified', $data['reason'], ['email' => $user->email]);

        return back()->with('status', 'Admin berhasil diverifikasi.');
    }

    public function resetPassword(Request $request, User $user, AdminAuditLogger $audit): RedirectResponse
    {
        $this->ensureManagedAdmin($user);
        $data = $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        $user->update(['password' => $data['password']]);
        $audit->record($user, 'admin.password_reset', $data['reason']);

        return back()->with('status', 'Password admin berhasil diperbarui.');
    }

    public function destroy(Request $request, User $user, AdminAuditLogger $audit): RedirectResponse
    {
        $this->ensureManagedAdmin($user);
        $data = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
            'confirmation' => ['required', 'in:HAPUS'],
        ]);

        abort_if($user->is(auth()->user()), 422, 'Anda tidak dapat menghapus akun sendiri.');
        if ($user->is_active && $user->hasRole('super-admin')) {
            $this->ensureAnotherActiveSuperAdminExists($user);
        }

        DB::transaction(function () use ($user, $audit, $data) {
            $audit->record($user, 'admin.deleted', $data['reason'], [
                'name' => $user->name,
                'email' => $user->email,
                'roles' => $user->getRoleNames()->all(),
            ]);
            $user->delete();
        });

        return redirect()->route('admin-management.index')->with('status', 'Admin berhasil dihapus.');
    }

    private function ensureManagedAdmin(User $user): void
    {
        abort_unless($user->hasAnyRole(['admin', 'super-admin']), 404);
    }

    private function ensureAnotherActiveSuperAdminExists(User $user): void
    {
        $count = User::query()->role('super-admin')->where('is_active', true)->whereKeyNot($user->id)->count();
        abort_if($count < 1, 422, 'Super-admin aktif terakhir tidak dapat dinonaktifkan, dihapus, atau diturunkan rolenya.');
    }
}
