<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\GameResource;
use App\Models\Game;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MerchantLaunchController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'merchant_id' => ['prohibited'],
            'seller_id' => ['prohibited'],
            'last_update' => ['prohibited'],

            'category_id' => [
                'required',
                'integer',
                'exists:categories,id',
            ],
            'name' => [
                'required',
                'string',
                'max:255',
                'regex:/\S/u',
            ],
            'description' => [
                'nullable',
                'string',
                'max:20000',
            ],
            'publish_at' => [
                'required',
                'date',
            ],
            'version' => [
                'required',
                'string',
                'max:50',
                'regex:/\S/u',
            ],
            'price' => [
                'required',
                'numeric',
                'decimal:0,2',
                'min:0',
                'max:9999999999.99',
            ],
            'age_rate' => [
                'required',
                'string',
                'max:20',
                'regex:/\S/u',
            ],
            'tag_ids' => [
                'sometimes',
                'array',
                'max:50',
            ],
            'tag_ids.*' => [
                'required',
                'integer',
                'distinct',
                'exists:tags, id',
            ],
        ], [
            'merchant_id.prohibited' => '商家歸屬由登入身分決定。',
            'seller_id.prohibited' => '請勿傳入 seller_id。',
            'last_update.prohibited' => '更新時間由系統設定。',
            'category_id.exists' => '指定的遊戲分類不存在。',
            'name.required' => '請輸入遊戲名稱。',
            'name.regex' => '遊戲名稱不能只有空白。',
            'version.regex' => '版本不能只有空白。',
            'age_rate.regex' => '年齡分級不能只有空白。',
            'price.min' => '價格不得小於 0。',
            'price.decimal' => '價格最多只能有兩位小數。',
            'price.max' => '價格超過資料庫可儲存的範圍。',
            'tag_ids.*.distinct' => '標籤不可重複。',
            'tag_ids.*.exists' => '指定的標籤不存在。',
        ]);

        $game = DB::transaction(function () use ($request, $validated): Game{
            $member = $request->user()
                ->merchantMember()
                ->lockForUpdate()
                ->first();

            abort_unless($member !== null, 403, '此帳號沒有賣家成員身分');

            $merchant = $member->merchant;

            abort_unless($merchant !== null, 403, '找不到所屬商家');

            $game = $merchant->games()->create([
                'category_id' => $validated['category_id'],
                'name' => trim($validated['name']),
                'description' => $validated['description'] ?? null,
                'publish_at' => $validated['publish_at'],
                'version' => trim($validated['version']),
                'price' => $validated['price'],
                'age_rate' => trim($validated['age_rate']),
                'last_update' => now(),
            ]);

            $game->tags()->sync($validated['tag_ids'] ?? []);

            return $game;
        });

        $game->load([
            'category',
            'tags',
            'merchant',
        ]);

        $game->loadCount('orderItems');

        return (new GameResource($game))
            ->response()
            ->setStatusCode(201);
    }
}
