<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\CurrentApp;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    /**
     * POST /api/auth/login
     * Body: { username, pin, device_name? } -> { token, user }
     */
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'username' => ['required', 'string', 'max:255'],
            'pin' => ['required', 'digits:6'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        // "username" boleh berisi user ID atau email. Yang dicari hanya user milik
        // aplikasi yang sedang dilayani: nasabah bank tidak bisa masuk JAMO, dan sebaliknya.
        $login = strtolower(trim($data['username']));
        $user = User::customers()->ofApp(CurrentApp::get())
            ->where(str_contains($login, '@') ? 'email' : 'username', $login)
            ->first();

        // Pesan sama untuk user tidak ada / PIN salah, agar tidak membocorkan user ID yang valid.
        if (! $user || ! Hash::check($data['pin'], $user->pin)) {
            return response()->json(['message' => __('User ID atau PIN salah.')], 401);
        }

        $token = $user->createToken($data['device_name'] ?? 'lumina-app')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => [
                'name' => $user->name,
                'username' => $user->username,
            ],
        ]);
    }

    /**
     * POST /api/auth/logout — mencabut token yang sedang dipakai.
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => __('Berhasil keluar.')]);
    }
}
