<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\ListRequest;
use App\Http\Requests\StoreAdminRequest;
use App\Http\Requests\UpdateAdminRequest;
use App\Http\Resources\AdminResource;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AdminController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(ListRequest $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', User::class);

        $admins = User::query()
            ->with(['roles.permissions', 'permissions'])
            ->when($request->validated('role'), fn ($query, $role) => $query->role($role))
            ->when($request->validated('status'), fn ($query, $status) => $query->where('is_active', $status === 'active'))
            ->listed($request);

        return AdminResource::collection($admins);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreAdminRequest $request): AdminResource
    {
        $validated = $request->validated();

        $admin = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'password' => Hash::make($validated['password']),
            'is_active' => $validated['is_active'] ?? true,
        ]);
        $admin->syncRoles([$validated['role']]);
        AuditLog::record('admin.created', $admin->id, ['role' => $validated['role']]);

        return new AdminResource($admin);
    }

    /**
     * Display the specified resource.
     */
    public function show(User $admin): AdminResource
    {
        Gate::authorize('view', $admin);

        return new AdminResource($admin->load('roles'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateAdminRequest $request, User $admin): AdminResource
    {
        Gate::authorize('update', $admin);
        $validated = $request->validated();

        if ($admin->is($request->user()) && array_key_exists('is_active', $validated) && ! $validated['is_active']) {
            throw ValidationException::withMessages(['is_active' => ['You cannot deactivate your own account.']]);
        }

        if ($admin->isSuperAdmin()) {
            $activeSuperAdminCount = User::role('Super Admin')
                ->where('is_active', true)
                ->count();

            $wouldDemote = isset($validated['role']) && $validated['role'] !== 'Super Admin';
            $wouldDeactivate = isset($validated['is_active']) && ! $validated['is_active'];

            if ($admin->is_active && ($wouldDemote || $wouldDeactivate) && $activeSuperAdminCount <= 1) {
                throw ValidationException::withMessages([
                    'admin' => ['The final active Super Admin cannot be demoted or deactivated.'],
                ]);
            }
        }

        if (empty($validated['password'])) {
            unset($validated['password']);
        } else {
            $validated['password'] = Hash::make($validated['password']);
        }

        // Change the signed-in object itself, or the session keeps the old password and ends.
        if ($admin->is($request->user())) {
            $admin = $request->user();
        }

        $admin->fill($validated);
        $changed = array_keys($admin->getDirty());
        $admin->save();

        if (isset($validated['role'])) {
            $admin->syncRoles([$validated['role']]);
        }

        // Field names only, so the password never reaches the log.
        AuditLog::record('admin.updated', $admin->id, array_filter(['changed' => $changed, 'role' => $validated['role'] ?? null]));

        return new AdminResource($admin->load('roles'));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function activate(User $admin): AdminResource
    {
        Gate::authorize('activate', $admin);
        $admin->update(['is_active' => true]);
        AuditLog::record('admin.activated', $admin->id);

        return new AdminResource($admin->load('roles'));
    }

    public function deactivate(User $admin): AdminResource
    {
        Gate::authorize('deactivate', $admin);
        $admin->update(['is_active' => false]);
        AuditLog::record('admin.deactivated', $admin->id);

        return new AdminResource($admin->load('roles'));
    }
}
