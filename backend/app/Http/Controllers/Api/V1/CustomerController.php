<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\CustomerRequest;
use App\Http\Requests\ListRequest;
use App\Http\Resources\CustomerResource;
use App\Models\Customer;
use App\Services\CustomerService;
use App\Support\MobileNumber;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class CustomerController extends Controller
{
    public function __construct(private readonly CustomerService $customers) {}

    public function index(ListRequest $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Customer::class);

        return CustomerResource::collection(
            Customer::query()
                ->status($request->validated('status'))
                ->when($request->user()->can('groups.view'), fn ($query) => $query->with('groups'))
                ->listed($request)
        );
    }

    public function lookup(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Customer::class);

        $mobile = MobileNumber::normalize($request->validate(['mobile' => ['required', 'string', 'max:20']])['mobile']);
        $customer = $mobile ? Customer::query()->usingNumber($mobile)->first() : null;

        return response()->json(['data' => $customer ? new CustomerResource($customer) : null]);
    }

    public function show(Request $request, Customer $customer): CustomerResource
    {
        Gate::authorize('view', $customer);

        if ($request->user()->can('groups.view')) {
            $customer->load('groups');
        }

        return new CustomerResource($customer);
    }

    public function store(CustomerRequest $request): CustomerResource
    {
        return new CustomerResource($this->customers->save(new Customer, $request->validated()));
    }

    public function update(CustomerRequest $request, Customer $customer): CustomerResource
    {
        return new CustomerResource($this->customers->save($customer, $request->validated()));
    }

    /** DELETE deactivates. Customer rows are never removed here. */
    public function destroy(Request $request, Customer $customer): CustomerResource
    {
        Gate::authorize('delete', $customer);

        return new CustomerResource($customer->setActive(false, $request->user()));
    }

    public function reactivate(Request $request, Customer $customer): CustomerResource
    {
        Gate::authorize('delete', $customer);

        return new CustomerResource($customer->setActive(true, $request->user()));
    }
}
