<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAdminRequest;
use App\Http\Requests\UpdateAdminRequest;
use App\Http\Resources\AdminResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class AdminController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', User::class);

        $admins = User::query()
            ->with('roles')
            ->when($request->string('search')->toString(), function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('role'), fn ($query) => $query->role($request->string('role')->toString()))
            ->when($request->filled('status'), fn ($query) => $query->where('is_active', $request->string('status')->toString() === 'active'))
            ->orderBy('name')
            ->paginate(max(5, min($request->integer('per_page', 15), 100)));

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
            'password' => Hash::make($validated['password']),
            'is_active' => $validated['is_active'] ?? true,
        ]);
        $admin->syncRoles([$validated['role']]);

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

        if (isset($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        }

        $admin->fill($validated);
        $admin->save();

        if (isset($validated['role'])) {
            $admin->syncRoles([$validated['role']]);
        }

        return new AdminResource($admin->load('roles'));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function activate(User $admin): AdminResource
    {
        Gate::authorize('activate', $admin);
        $admin->update(['is_active' => true]);
        return new AdminResource($admin->load('roles'));
    }

    public function deactivate(User $admin): AdminResource
    {
        Gate::authorize('deactivate', $admin);
        $admin->update(['is_active' => false]);
        return new AdminResource($admin->load('roles'));
    }
}
