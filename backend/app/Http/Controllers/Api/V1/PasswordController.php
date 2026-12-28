<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rules\Password;

/** An admin changing their own password. Sanctum then signs out their other sessions. */
class PasswordController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $data = $request->validate([
            'current_password' => ['required', 'string', 'current_password:web'],
            'password' => ['required', 'string', 'confirmed', 'different:current_password', Password::defaults()],
        ]);

        $request->user()->update(['password' => $data['password']]);
        AuditLog::record('admin.password_changed', $request->user()->id);

        return response()->noContent();
    }
}
