<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        $credentials['is_active'] = true;

        if (! Auth::guard('web')->attempt($credentials)) {
            throw ValidationException::withMessages([
                'email' => ['اطلاعات ورود صحیح نیست یا حساب کاربری غیرفعال است.'],
            ]);
        }

        $user = $request->user('web');

        if (! $user || ! in_array($user->role, ['admin', 'editor'], true)) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return response()->json([
                'message' => 'دسترسی به پنل مدیریت برای این حساب مجاز نیست.',
            ], 403);
        }

        $request->session()->regenerate();

        $user->forceFill(['last_login_at' => now()])->save();

        return response()->json([
            'message' => 'ورود با موفقیت انجام شد.',
            'data' => ['user' => $this->userPayload($user)],
        ]);
    }

    public function user(Request $request): JsonResponse
    {
        return response()->json([
            'data' => ['user' => $this->userPayload($request->user())],
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json([
            'message' => 'با موفقیت از حساب خارج شدید.',
        ]);
    }

    private function userPayload($user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'last_login_at' => $user->last_login_at?->toISOString(),
        ];
    }
}
