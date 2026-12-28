<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\ListRequest;
use App\Http\Resources\CustomerResource;
use App\Models\Customer;
use App\Models\Group;
use App\Services\GroupService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/** Membership of one group. Member details are customer data, so both permissions apply. */
class GroupCustomerController extends Controller
{
    public function __construct(private readonly GroupService $groups) {}

    public function index(ListRequest $request, Group $group): AnonymousResourceCollection
    {
        Gate::authorize('view', $group);
        Gate::authorize('viewAny', Customer::class);

        return CustomerResource::collection(
            Customer::query()
                ->whereHas('groups', fn ($query) => $query->whereKey($group->id))
                ->status($request->validated('status'))
                ->listed($request)
        );
    }

    public function store(Request $request, Group $group): Response
    {
        Gate::authorize('attach', $group);
        Gate::authorize('viewAny', Customer::class);

        $data = $request->validate(['customer_id' => ['required', 'integer', 'exists:customers,id']]);
        $this->groups->attach($group, Customer::findOrFail($data['customer_id']));

        return response()->noContent(201);
    }

    public function destroy(Group $group, Customer $customer): Response
    {
        Gate::authorize('detach', $group);

        $this->groups->detach($group, $customer);

        return response()->noContent();
    }
}
