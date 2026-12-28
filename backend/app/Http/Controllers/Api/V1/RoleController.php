<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\RoleRequest;
use App\Http\Resources\RoleResource;
use App\Models\AuditLog;
use App\Support\Permissions;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        abort_unless($request->user()->isSuperAdmin(), 403);

        return RoleResource::collection(Role::with('permissions')->orderBy('name')->get())
            ->additional(['meta' => ['assignable_permissions' => Permissions::ASSIGNABLE]]);
    }

    public function store(RoleRequest $request): RoleResource
    {
        $role = Role::create(['name' => $request->validated('name'), 'guard_name' => 'web']);
        $role->syncPermissions($request->validated('permissions'));
        AuditLog::record('role.created', $role->id, ['name' => $role->name, 'permissions' => $request->validated('permissions')]);

        return new RoleResource($role->load('permissions'));
    }

    public function update(RoleRequest $request, Role $role): RoleResource
    {
        abort_if($role->name === Permissions::SUPER_ADMIN, 403, 'The Super Admin role cannot be edited.');

        $name = $request->validated('name', $role->name);
        abort_if($role->name === Permissions::STAFF && $name !== $role->name, 422, 'The Staff role cannot be renamed.');

        $role->update(['name' => $name]);
        $role->syncPermissions($request->validated('permissions'));
        AuditLog::record('role.updated', $role->id, ['name' => $role->name, 'permissions' => $request->validated('permissions')]);

        return new RoleResource($role->load('permissions'));
    }
}
