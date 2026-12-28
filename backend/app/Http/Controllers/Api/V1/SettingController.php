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
            ...Setting::shop(),
        ]]);
    }

    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            Setting::ALLOW_NEGATIVE_STOCK => ['sometimes', 'required', 'boolean'],
            'shop_name' => ['sometimes', 'required', 'string', 'max:80'],
            'shop_address' => ['sometimes', 'nullable', 'string', 'max:300'],
            'shop_phone' => ['sometimes', 'nullable', 'string', 'max:60'],
            'shop_gstin' => ['sometimes', 'nullable', 'string', 'max:20'],
            'invoice_terms' => ['sometimes', 'nullable', 'string', 'max:1000'],
        ]);

        foreach ($data as $key => $value) {
            if ($key === Setting::ALLOW_NEGATIVE_STOCK) {
                Setting::toggle($key, (bool) $value);
            } else {
                Setting::query()->updateOrCreate(['key' => $key], ['value' => (string) $value]);
            }
        }

        AuditLog::record('settings.updated', null, $data);

        return $this->show();
    }
}
