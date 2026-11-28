<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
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

        $token = $this->createShopToken($user, 'forge-shop', 'shop', '玩家登入。');

        return response()->json(['data' => [
            'player_id' => $user->id,
            'token' => $token,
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

        $token = $this->createShopToken($user, 'forge-merchant', 'merchant', '賣家登入。');

        return response()->json([
            'data' => [
                'user_id' => $user->id,
                'merchant_id' => $member->merchant_id,
                'name' => $member->name,
                'level' => $member->level,
                'token' => $token,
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

            $token = $user->createToken('admin-support', ['admin'], now()->addMinutes(30));
            $user->operateRecords()->create(['log' => '管理員登入。']);

            return $token->plainTextToken;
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

    private function createShopToken(User $user, string $name, string $ability, string $log): string
    {
        return DB::transaction(function () use ($user, $name, $ability, $log): string {
            $token = $user->createToken($name, [$ability], now()->addHours(8));
            $user->operateRecords()->create(['log' => $log]);

            return $token->plainTextToken;
        });
    }
}
