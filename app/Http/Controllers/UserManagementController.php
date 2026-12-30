<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserManagementController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('manage-master-data');

        $actor = $request->user();
        $roleFilter = $request->string('role')->toString();
        $search = trim($request->string('q')->toString());

        $users = User::query()
            ->when(! $actor?->isSuperAdmin(), fn ($query) => $query->where('role', '!=', UserRole::SuperAdmin->value))
            ->when($roleFilter !== '', fn ($query) => $query->where('role', $roleFilter))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('is_active')
            ->orderBy('role')
            ->orderBy('name')
            ->get();

        return view('users.index', [
            'users' => $users,
            'assignableRoles' => $this->assignableRolesFor($actor),
            'roleFilter' => $roleFilter,
            'search' => $search,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('manage-master-data');

        $actor = $request->user();
        $allowedRoles = $this->assignableRolesFor($actor);
        $allowedRoleValues = array_map(static fn (UserRole $role): string => $role->value, $allowedRoles);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')],
            'role' => ['required', 'string', Rule::in($allowedRoleValues)],
            'password' => ['required', 'string', 'min:8', 'max:100'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        User::create([
            'name' => trim($validated['name']),
            'email' => strtolower(trim($validated['email'])),
            'role' => UserRole::from($validated['role']),
            'password' => Hash::make($validated['password']),
            'is_active' => $request->boolean('is_active', true),
            'email_verified_at' => now(),
        ]);

        return redirect()
            ->route('users.index')
            ->with('status', 'Akun guru/petugas baru berhasil ditambahkan.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('manage-master-data');

        $actor = $request->user();
        $this->ensureActorCanManageTarget($actor, $user);

        $allowedRoles = $this->assignableRolesFor($actor);
        $allowedRoleValues = array_map(static fn (UserRole $role): string => $role->value, $allowedRoles);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', 'string', Rule::in($allowedRoleValues)],
        ]);

        $newRole = UserRole::from($validated['role']);

        if ($user->isAdmin() && $user->is_active && $newRole !== UserRole::Admin) {
            $activeAdminCount = User::query()
                ->where('role', UserRole::Admin->value)
                ->where('is_active', true)
                ->count();

            if ($activeAdminCount <= 1) {
                return redirect()
                    ->route('users.index')
                    ->withErrors(['user' => 'Tidak dapat mengubah role admin aktif terakhir.']);
            }
        }

        if ($user->isSuperAdmin() && $user->is_active && $newRole !== UserRole::SuperAdmin) {
            $activeSuperAdminCount = User::query()
                ->where('role', UserRole::SuperAdmin->value)
                ->where('is_active', true)
                ->count();

            if ($activeSuperAdminCount <= 1) {
                return redirect()
                    ->route('users.index')
                    ->withErrors(['user' => 'Tidak dapat mengubah role super admin aktif terakhir.']);
            }
        }

        $user->update([
            'name' => trim($validated['name']),
            'email' => strtolower(trim($validated['email'])),
            'role' => $newRole,
        ]);

        return redirect()
            ->route('users.index')
            ->with('status', 'Data akun '.$user->name.' berhasil diperbarui.');
    }

    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('manage-master-data');

        $this->ensureActorCanManageTarget($request->user(), $user);

        $validated = $request->validate([
            'password' => ['required', 'string', 'min:8', 'max:100'],
        ]);

        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        return redirect()
            ->route('users.index')
            ->with('status', 'Kata sandi '.$user->name.' berhasil direset.');
    }

    public function toggle(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('manage-master-data');

        $actor = $request->user();
        $this->ensureActorCanManageTarget($actor, $user);

        if ($actor?->id === $user->id) {
            return redirect()
                ->route('users.index')
                ->withErrors(['user' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.']);
        }

        if ($user->isAdmin() && $user->is_active) {
            $activeAdminCount = User::query()
                ->where('role', UserRole::Admin->value)
                ->where('is_active', true)
                ->count();

            if ($activeAdminCount <= 1) {
                return redirect()
                    ->route('users.index')
                    ->withErrors(['user' => 'Tidak dapat menonaktifkan admin aktif terakhir.']);
            }
        }

        if ($user->isSuperAdmin() && $user->is_active) {
            $activeSuperAdminCount = User::query()
                ->where('role', UserRole::SuperAdmin->value)
                ->where('is_active', true)
                ->count();

            if ($activeSuperAdminCount <= 1) {
                return redirect()
                    ->route('users.index')
                    ->withErrors(['user' => 'Tidak dapat menonaktifkan super admin aktif terakhir.']);
            }
        }

        $user->update([
            'is_active' => ! $user->is_active,
        ]);

        $label = $user->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()
            ->route('users.index')
            ->with('status', 'Akun '.$user->name.' berhasil '.$label.'.');
    }

    /**
     * @return list<UserRole>
     */
    private function assignableRolesFor(?User $actor): array
    {
        $roles = [
            UserRole::WaliKelas,
            UserRole::OperatorGerbang,
            UserRole::Kepsek,
            UserRole::Admin,
        ];

        if ($actor?->isSuperAdmin()) {
            $roles[] = UserRole::SuperAdmin;
        }

        return $roles;
    }

    private function ensureActorCanManageTarget(?User $actor, User $target): void
    {
        if ($target->isSuperAdmin() && ! $actor?->isSuperAdmin()) {
            abort(403, 'Anda tidak berwenang. Hubungi Developer');
        }
    }
}