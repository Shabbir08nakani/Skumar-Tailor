<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProfileRequest;
use App\Http\Resources\AdminResource;
use App\Models\AuditLog;

class ProfileController extends Controller
{
    public function __invoke(ProfileRequest $request): AdminResource
    {
        $admin = $request->user();
        $admin->fill($request->safe()->only(['name', 'email', 'phone']));
        $changed = array_keys($admin->getDirty());
        $admin->save();

        if ($changed) {
            AuditLog::record('admin.profile_updated', $admin->id, ['changed' => $changed]);
        }

        return new AdminResource($admin);
    }
}
