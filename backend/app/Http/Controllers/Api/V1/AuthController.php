<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Resources\AdminResource;
use App\Models\AuditLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(LoginRequest $request): JsonResponse
    {
        $credentials = $request->validated();

        if (! Auth::attempt($credentials)) {
            $this->logRefusedSignIn($request, $credentials['email'], 'wrong_credentials');

            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        $request->session()->regenerate();
        $admin = $request->user();

        if (! $admin->is_active) {
            $this->logRefusedSignIn($request, $credentials['email'], 'inactive_account');
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            throw ValidationException::withMessages([
                'email' => ['This administrator account is inactive.'],
            ]);
        }

        $admin->forceFill(['last_login_at' => now()])->save();
        AuditLog::record('auth.signed_in', $admin->id);
        Log::info('Signed in', ['user_id' => $admin->id, 'ip' => $request->ip()]);

        return response()->json([
            'admin' => new AdminResource($admin),
        ]);
    }

    public function me(Request $request): AdminResource
    {
        return new AdminResource($request->user());
    }

    public function logout(Request $request): JsonResponse
    {
        AuditLog::record('auth.signed_out', $request->user()->id);
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['message' => 'Logged out successfully.']);
    }

    /** The password itself is never recorded. */
    private function logRefusedSignIn(Request $request, string $email, string $reason): void
    {
        AuditLog::record('auth.sign_in_failed', null, ['email' => $email, 'reason' => $reason]);
        Log::warning('Refused sign-in', ['email' => $email, 'reason' => $reason, 'ip' => $request->ip()]);
    }
}
