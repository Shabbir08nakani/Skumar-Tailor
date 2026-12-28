<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function show(): JsonResponse
    {
        return response()->json(['data' => [
            Setting::ALLOW_NEGATIVE_STOCK => Setting::enabled(Setting::ALLOW_NEGATIVE_STOCK),
        ]]);
    }

    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([Setting::ALLOW_NEGATIVE_STOCK => ['required', 'boolean']]);
        Setting::toggle(Setting::ALLOW_NEGATIVE_STOCK, (bool) $data[Setting::ALLOW_NEGATIVE_STOCK]);

        AuditLog::record('settings.updated', null, $data);

        return $this->show();
    }
}
