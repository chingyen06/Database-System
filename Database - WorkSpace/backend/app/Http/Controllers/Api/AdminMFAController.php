<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;
use PragmaRX\Google2FA\Google2FA;

class AdminMfaController extends Controller
{
    public function session(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        $guard = Auth::guard('web');

        abort_unless(
            $guard->validate($credentials),
            401,
            '管理員帳號或密碼不正確，或無法進行 MFA 設定。'
        );

        $user = $guard->getLastAttempted();

        $token = DB::transaction(function () use ($user) {
            $admin = $user->admin()
                ->lockForUpdate()
                ->first();

            abort_unless(
                $admin !== null
                    && $admin->is_active
                    && $admin->two_factor_confirmed_at === null,
                401,
                '管理員帳號或密碼不正確，或無法進行 MFA 設定。'
            );

            $user->tokens()
                ->where('name', 'admin-mfa-setup')
                ->delete();

            return $user->createToken(
                'admin-mfa-setup',
                ['admin:mfa-setup'],
                now()->addMinutes(10)
            );
        });

        return response()->json([
            'data' => [
                'token' => $token->plainTextToken,
                'expires_in' => 600,
                'next_step' => 'setup_mfa',
            ],
        ])->header('Cache-Control', 'no-store');
    }

    public function setup(Request $request): JsonResponse
    {
        $data = DB::transaction(function () use ($request): array {
            $admin = $this->lockPendingAdmin($request);

            $google2fa = new Google2FA();

            // 重試時沿用密鑰，不讓已加入驗證器的設定失效。
            if ($admin->two_factor_secret === null) {
                $admin->two_factor_secret =
                    $google2fa->generateSecretKey(32);

                $admin->save();
            }

            return [
                'issuer' => 'Forge Admin',
                'account' => $request->user()->email,
                'secret' => $admin->two_factor_secret,
                'otpauth_url' => $google2fa->getQRCodeUrl(
                    'Forge Admin',
                    $request->user()->email,
                    $admin->two_factor_secret
                ),
            ];
        });

        return response()->json([
            'data' => $data,
        ])->header('Cache-Control', 'no-store');
    }

    public function confirm(Request $request): JsonResponse
    {
        $validated = $request->validate([
            // 必須使用字串，保留開頭的 0。
            'code' => ['required', 'string', 'regex:/^[0-9]{6}$/'],
        ]);

        $recoveryCodes = DB::transaction(function () use (
            $request,
            $validated
        ): array {
            $admin = $this->lockPendingAdmin($request);

            abort_unless(
                $admin->two_factor_secret !== null,
                409,
                '請先取得 MFA 設定密鑰。'
            );

            $google2fa = new Google2FA();

            $matchedStep = $google2fa->verifyKeyNewer(
                $admin->two_factor_secret,
                $validated['code'],
                $admin->last_totp_step ?? 0,
                1
            );

            abort_if(
                $matchedStep === false,
                422,
                '驗證碼不正確、已使用或已過期。'
            );

            $plainCodes = [];

            for ($i = 0; $i < 8; $i++) {
                $plainCodes[] = bin2hex(random_bytes(16));
            }

            $admin->recovery_codes = array_map(
                fn (string $code): string => Hash::make($code),
                $plainCodes
            );

            $admin->last_totp_step = $matchedStep;
            $admin->two_factor_confirmed_at = now();
            $admin->save();

            $request->user()->tokens()
                ->where('name', 'admin-mfa-setup')
                ->delete();

            return $plainCodes;
        });

        return response()->json([
            'message' => 'MFA 綁定成功，請妥善保存復原碼。',
            'data' => [
                'recovery_codes' => $recoveryCodes,
            ],
        ])->header('Cache-Control', 'no-store');
    }

    private function lockPendingAdmin(Request $request): Admin
    {
        $admin = $request->user()
            ->admin()
            ->lockForUpdate()
            ->first();

        abort_unless(
            $admin !== null && $admin->is_active,
            403,
            '無法使用管理員 MFA 設定。'
        );

        $currentToken = $request->user()->currentAccessToken();

        abort_unless(
            $currentToken instanceof PersonalAccessToken,
            403,
            '請使用 MFA 設定專用 Token。'
        );

        $token = $request->user()->tokens()
            ->whereKey($currentToken->getKey())
            ->first();

        abort_unless(
            $token !== null
                && $token->name === 'admin-mfa-setup'
                && $token->can('admin:mfa-setup')
                && $token->expires_at !== null
                && $token->expires_at->isFuture(),
            401,
            'MFA 設定 Token 已失效，請重新驗證密碼。'
        );

        abort_unless(
            $admin->two_factor_confirmed_at === null,
            409,
            '此帳號已完成 MFA 綁定。'
        );

        return $admin;
    }
}