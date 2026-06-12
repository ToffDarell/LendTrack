<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\Branch;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', User::class);

        $roles = $this->availableRoles();

        $filters = $request->validate([
            'role' => ['nullable', Rule::in($roles->pluck('name')->all())],
            'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
        ]);

        $users = User::query()
            ->with(['branch', 'roles'])
            ->when($filters['role'] ?? null, static function ($query, string $role): void {
                $query->whereHas('roles', static function ($roleQuery) use ($role): void {
                    $roleQuery->where('name', $role);
                });
            })
            ->when($filters['branch_id'] ?? null, static fn ($query, int $branchId) => $query->where('branch_id', $branchId))
            ->when($filters['status'] ?? null, static function ($query, string $status): void {
                $query->where('is_active', $status === 'active');
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $branches = Branch::query()->orderBy('name')->get();

        return view('users.index', compact('users', 'branches', 'filters', 'roles'));
    }

    public function create(): View
    {
        $this->authorize('create', User::class);

        $branches = Branch::query()->orderBy('name')->get();
        $generatedPassword = old('generated_password', Str::upper(Str::random(10)));
        $selectedRole = (string) old('role', 'viewer');
        $selectedPermissions = old('permissions', self::permissionsForRole($selectedRole));
        $roles = $this->availableRoles();

        return view('users.create', [
            'branches' => $branches,
            'roles' => $roles,
            'generatedPassword' => $generatedPassword,
            'selectedRole' => $selectedRole,
            'permissionGroups' => self::groupedAssignable(),
            'permissionLabels' => self::permissionLabels(),
            'selectedPermissions' => $selectedPermissions,
            'rolePermissionMap' => $this->rolePermissionMap($roles),
        ]);
    }

    public function store(StoreUserRequest $request): View|RedirectResponse
    {
        $this->authorize('create', User::class);

        $validated = $request->validated();
        $password = $validated['generated_password'] ?? Str::upper(Str::random(10));

        $user = User::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $password,
            'branch_id' => $validated['branch_id'] ?? null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        $this->syncUserAccess($request, $user, $validated['role'], $validated['permissions'] ?? null);

        return view('users.password', [
            'user' => $user,
            'password' => $password,
            'credentialsEmailed' => false,
        ]);
    }

    public function show(User $user): View
    {
        $this->authorize('view', $user);

        $user->load(['branch', 'roles']);

        return view('users.show', [
            'user' => $user,
            'permissionLabels' => self::permissionLabels(),
            'selectedPermissions' => $user->permissionMatrixSelection(),
            'usesCustomPermissions' => $user->hasCustomPermissions(),
        ]);
    }

    public function edit(User $user): View
    {
        $this->authorize('update', $user);

        $branches = Branch::query()->orderBy('name')->get();
        $roles = $this->availableRoles();
        $user->load(['branch', 'roles']);

        return view('users.edit', [
            'user' => $user,
            'branches' => $branches,
            'roles' => $roles,
            'permissionGroups' => self::groupedAssignable(),
            'permissionLabels' => self::permissionLabels(),
            'selectedPermissions' => old('permissions', $user->permissionMatrixSelection()),
            'rolePermissionMap' => $this->rolePermissionMap($roles),
        ]);
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $this->authorize('update', $user);

        $validated = $request->validated();

        $user->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'branch_id' => $validated['branch_id'] ?? null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        $this->syncUserAccess($request, $user, $validated['role'], $validated['permissions'] ?? null);

        return redirect('/users/'.$user->id)->with('success', 'User updated successfully.');
    }

    public function destroy(User $user): RedirectResponse
    {
        $this->authorize('delete', $user);

        if (auth()->id() === $user->id) {
            return redirect('/users')->with('error', 'You cannot delete your own account.');
        }

        $user->delete();

        return redirect('/users')->with('success', 'User deleted successfully.');
    }

    private static function permissionsForRole(string $role): array
    {
        return optional(Role::whereName($role)->first())->permissions->pluck('name')->values()->all() ?? [];
    }

    private static function groupedAssignable(): array
    {
        return Permission::all()
            ->sortBy('name')
            ->groupBy(fn (Permission $p) => explode('.', $p->name)[0] ?? 'other')
            ->map(fn ($group) => $group->pluck('name')->values()->all())
            ->all();
    }

    private static function permissionLabels(): array
    {
        return Permission::all()
            ->pluck('name', 'name')
            ->map(fn (string $name) => Str::of($name)->replace('.', ' ')->title())
            ->all();
    }

    private static function assignable(): array
    {
        return Permission::all()->pluck('name')->all();
    }

    /**
     * @param  array<int, string>|null  $selectedPermissions
     * @return array<int, string>
     */
    protected function resolvePermissionSelection(Request $request, string $role, ?array $selectedPermissions): array
    {
        $permissions = $request->boolean('permissions_present')
            ? ($selectedPermissions ?? [])
            : self::permissionsForRole($role);

        return array_values(array_unique(array_filter($permissions, static fn (string $permission): bool => in_array($permission, self::assignable(), true))));
    }

    protected function syncUserAccess(Request $request, User $user, string $role, ?array $selectedPermissions): void
    {
        $user->syncRoles([$role]);

        $resolvedPermissions = $this->resolvePermissionSelection($request, $role, $selectedPermissions);
        $rolePermissions = self::permissionsForRole($role);

        sort($resolvedPermissions);
        sort($rolePermissions);

        if ($resolvedPermissions === $rolePermissions) {
            $user->syncPermissions([]);

            return;
        }

        $user->syncPermissions([
            'RBAC_CUSTOMIZED',
            ...$resolvedPermissions,
        ]);
    }

    /**
     * @return \Illuminate\Support\Collection<int, Role>
     */
    protected function availableRoles()
    {
        return Role::query()
            ->where('guard_name', 'web')
            ->orderByRaw("
                CASE
                    WHEN name = 'tenant_admin' THEN 0
                    WHEN name = 'branch_manager' THEN 1
                    WHEN name = 'loan_officer' THEN 2
                    WHEN name = 'cashier' THEN 3
                    WHEN name = 'viewer' THEN 4
                    ELSE 5
                END
            ")
            ->orderBy('name')
            ->get();
    }

    /**
     * @param  \Illuminate\Support\Collection<int, Role>  $roles
     * @return array<string, array<int, string>>
     */
    protected function rolePermissionMap($roles): array
    {
        $map = [];

        foreach ($roles as $role) {
            $map[$role->name] = self::permissionsForRole($role->name);
        }

        return $map;
    }
}
