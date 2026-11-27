<?php

namespace App\Http\Middleware;

use App\Models\Admin;
use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminSession
{
    public function handle(Request $request, Closure $next, ?string $level = null): Response
    {
        $user = $request->user();
        $token = $user->currentAccessToken();

        abort_unless(
            $token instanceof PersonalAccessToken && in_array('admin', $token->abilities ?? [], true),
            403,
            '請先完成管理員登入。'
        );

        $admin = $user->admin()->first();
        abort_unless($admin?->is_active, 403, '管理員帳號無法使用。');
        abort_if($level !== null && $admin->level !== $level, 403, '此操作僅限最高管理員。');

        $request->attributes->set(Admin::class, $admin);

        return $next($request);
    }
}
