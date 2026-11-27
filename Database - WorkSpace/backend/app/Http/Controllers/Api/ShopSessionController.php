<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\PersonalAccessToken;

class ShopSessionController extends Controller
{
    public function storePlayer(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => 'required|email|max:255',
            'password' => 'required|string|max:255',
        ]);

        $guard = Auth::guard('web');
        abort_unless($guard->validate($credentials), 401, '玩家帳號或密碼不正確。');

        $user = $guard->getLastAttempted();
        abort_unless($user->player()->exists(), 401, '玩家帳號或密碼不正確。');

        $token = $user->createToken('forge-shop', ['shop'], now()->addHours(8));

        return response()->json(['data' => [
            'player_id' => $user->id,
            'token' => $token->plainTextToken,
        ]]);
    }

    public function storeMerchant(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        $guard = Auth::guard('web');

        abort_unless($guard->validate($credentials), 401, '賣家帳號或密碼不正確');

        $user = $guard->getLastAttempted();

        $member = $user->merchantMember()
            ->with('merchant')
            ->first();

        abort_unless($member !== null && $member->merchant !== null, 401, '賣家帳號或密碼不正確');

        $token = $user->createToken('forge-merchant', ['merchant'], now()->addHours(8));

        return response()->json([
            'data' => [
                'user_id' => $user->id,
                'merchant_id' => $member->merchant_id,
                'name' => $member->name,
                'level' => $member->level,
                'token' => $token->plainTextToken,
            ],
        ]);
    }

    public function storeAdmin(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        $guard = Auth::guard('web');
        abort_unless($guard->validate($credentials), 401, '管理員帳號或密碼不正確。');

        $user = $guard->getLastAttempted();
        $token = DB::transaction(function () use ($user): string {
            $admin = $user->admin()->lockForUpdate()->first();
            abort_unless($admin?->is_active, 401, '管理員帳號或密碼不正確。');

            $user->tokens()->where('name', 'admin-support')->delete();

            return $user->createToken('admin-support', ['admin'], now()->addMinutes(30))->plainTextToken;
        });

        return response()->json(['data' => ['token' => $token]])->header('Cache-Control', 'no-store');
    }

    public function destroy(Request $request): JsonResponse
    {
        $token = $request->user()->currentAccessToken();
        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }

        return response()->json(['data' => null]);
    }
}
