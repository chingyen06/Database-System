<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Merchant;
use App\Models\MerchantMember;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MerchantManagerController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $member = $this->member($request);
        $merchant = $member->merchant;

        return response()->json(['data' => [
            'merchant_id' => $merchant->id,
            'manager' => $merchant->manager->only(['user_id', 'name', 'level']),
            'can_transfer' => $merchant->manager_id === $member->user_id,
            'members' => $merchant->members()->orderBy('user_id')->get(['user_id', 'name', 'level']),
        ]]);
    }

    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate(['manager_id' => ['required', 'integer', 'min:1']]);
        $member = $this->member($request);

        $data = DB::transaction(function () use ($member, $validated): array {
            $merchant = Merchant::query()->lockForUpdate()->findOrFail($member->merchant_id);
            abort_unless($merchant->manager_id === $member->user_id, 403, '只有目前的商家主管可以交接。');

            $manager = $merchant->members()->findOrFail($validated['manager_id']);
            $merchant->manager_id = $manager->user_id;
            $merchant->save();

            return [
                'merchant_id' => $merchant->id,
                'manager' => $manager->only(['user_id', 'name', 'level']),
            ];
        }, 3);

        return response()->json(['data' => $data]);
    }

    private function member(Request $request): MerchantMember
    {
        $member = $request->user()->merchantMember()->first();
        abort_unless($member !== null, 403, '找不到帳號所屬的商家。');

        return $member;
    }
}
