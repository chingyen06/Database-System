<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminAccountsController extends Controller
{
    public function index(): JsonResponse
    {
        $accounts = Admin::query()
            ->where('level', '<>', Admin::SUPER_ADMIN)
            ->orderBy('user_id')
            ->get(['user_id', 'name', 'level', 'is_active']);

        return response()->json(['data' => $accounts]);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $request->validate(['is_active' => ['required', 'boolean']]);
        $isActive = $request->boolean('is_active');

        DB::transaction(function () use ($request, $id, $isActive): void {
            $admin = Admin::query()
                ->where('level', '<>', Admin::SUPER_ADMIN)
                ->lockForUpdate()
                ->findOrFail($id);

            $admin->is_active = $isActive;
            $admin->save();

            if (! $isActive) {
                $admin->user->tokens()->where('name', 'admin-support')->delete();
            }

            if ($admin->wasChanged('is_active')) {
                $action = $isActive ? '啟用' : '停用';
                $request->user()->operateRecords()->create(['log' => "{$action}管理員 #{$admin->user_id}。"]);
            }
        });

        return response()->json(['data' => ['user_id' => $id, 'is_active' => $isActive]]);
    }
}
