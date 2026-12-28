<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\GroupRequest;
use App\Http\Requests\ListRequest;
use App\Http\Resources\GroupResource;
use App\Models\Group;
use App\Services\GroupService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class GroupController extends Controller
{
    public function __construct(private readonly GroupService $groups) {}

    public function index(ListRequest $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Group::class);

        return GroupResource::collection(
            Group::query()->status($request->validated('status'))->withCount('customers')->listed($request)
        );
    }

    public function show(Group $group): GroupResource
    {
        Gate::authorize('view', $group);

        return $this->resource($group);
    }

    public function store(GroupRequest $request): GroupResource
    {
        return $this->resource($this->groups->save(new Group, $request->validated()));
    }

    public function update(GroupRequest $request, Group $group): GroupResource
    {
        return $this->resource($this->groups->save($group, $request->validated()));
    }

    /** DELETE deactivates. Group rows and their members are kept. */
    public function destroy(Request $request, Group $group): GroupResource
    {
        Gate::authorize('delete', $group);

        return $this->resource($group->setActive(false, $request->user()));
    }

    public function reactivate(Request $request, Group $group): GroupResource
    {
        Gate::authorize('delete', $group);

        return $this->resource($group->setActive(true, $request->user()));
    }

    private function resource(Group $group): GroupResource
    {
        return new GroupResource($group->loadCount('customers'));
    }
}
