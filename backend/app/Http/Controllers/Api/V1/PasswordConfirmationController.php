<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Middleware\EnsurePasswordConfirmed;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PasswordConfirmationController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $request->validate(['password' => ['required', 'string', 'current_password:web']]);
        $request->session()->put(EnsurePasswordConfirmed::SESSION_KEY, now()->timestamp);

        return response()->noContent();
    }
}
