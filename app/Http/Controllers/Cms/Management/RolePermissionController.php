<?php

namespace App\Http\Controllers\Cms\Management;

use App\Actions\Cms\Management\RolePermission\UpdateRolePermissionsAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Cms\Management\RolePermission\UpdateRolePermissionRequest;
use App\Models\Spatie\Permission;
use App\Models\Spatie\Role;
use Illuminate\Support\Facades\Gate;
use Spatie\Permission\Models\Role as SpatieRole;

class RolePermissionController extends Controller
{
    protected string $resource = Role::class;

    public function index(SpatieRole $role)
    {
        Gate::authorize('validate'.$this->resource);
        $this->ensureCanManageRole($role);

        return inertia('cms/management/role/Permission', [
            'role' => $role,
            'permissions' => inertia()->defer(fn () => $this->getPermissions($role)),
        ]);
    }

    /**
     * Get all permissions.
     */
    private function getPermissions(SpatieRole $role)
    {
        $permissionSources = Permission::all();
        $permissions = [];

        // Get all permission sources
        foreach ($permissionSources as $perm) {
            if (! str_contains($perm->name, 'App\\')) {
                continue;
            }

            $parts = explode('App\\', $perm->name, 2);
            $model = 'App\\'.$parts[1];
            $permission = $parts[0];

            $permissions[$model][$permission] = false;
        }

        // Check if role has permissions
        foreach ($role->permissions->pluck('name') as $perm) {
            if (! is_string($perm) || ! str_contains($perm, 'App\\')) {
                continue;
            }

            $parts = explode('App\\', $perm, 2);
            $model = 'App\\'.$parts[1];
            $permission = $parts[0];

            $permissions[$model][$permission] = true;
        }

        return $permissions;
    }

    public function checkAllPermissions(SpatieRole $role, UpdateRolePermissionsAction $action)
    {
        Gate::authorize('update'.$this->resource);
        $this->ensureCanManageRole($role);

        abort_unless(auth()->user()?->hasRole('superadmin'), 403, 'Hanya superadmin yang dapat memberikan seluruh hak akses.');

        $action->assignAll($role);

        return back();
    }

    public function uncheckAllPermissions(SpatieRole $role, UpdateRolePermissionsAction $action)
    {
        Gate::authorize('update'.$this->resource);
        $this->ensureCanManageRole($role);

        abort_if($role->name === 'superadmin', 403, 'Hak akses role superadmin tidak dapat dicabut seluruhnya.');

        $action->revokeAll($role);

        return back();
    }

    public function checkPermissions(UpdateRolePermissionRequest $request, SpatieRole $role, UpdateRolePermissionsAction $action)
    {
        Gate::authorize('update'.$this->resource);
        $this->ensureCanManageRole($role);

        $permission = (string) $request->validated('permission');
        abort_if(
            ! auth()->user()?->hasRole('superadmin') && ! auth()->user()?->can($permission),
            403,
            'Anda tidak dapat memberikan hak akses yang tidak Anda miliki.',
        );

        $action->assign($role, $permission);

        return back();
    }

    public function uncheckPermissions(UpdateRolePermissionRequest $request, SpatieRole $role, UpdateRolePermissionsAction $action)
    {
        Gate::authorize('update'.$this->resource);
        $this->ensureCanManageRole($role);

        abort_if($role->name === 'superadmin', 403, 'Hak akses role superadmin tidak dapat dicabut.');

        $action->revoke($role, (string) $request->validated('permission'));

        return back();
    }

    protected function ensureCanManageRole(SpatieRole $role): void
    {
        $actor = auth()->user();
        $isSuperAdmin = (bool) $actor?->hasRole('superadmin');

        if ($role->name === 'superadmin' && ! $isSuperAdmin) {
            abort(403, 'Anda tidak memiliki izin untuk mengelola hak akses role superadmin.');
        }

        if (! $isSuperAdmin && $actor?->hasRole($role->name)) {
            abort(403, 'Anda tidak dapat mengubah hak akses role Anda sendiri.');
        }
    }
}
