<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\GameResource;
use App\Models\Game;
use App\Models\Media;
use App\Models\Merchant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class MerchantLaunchController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate(['page' => ['sometimes', 'integer', 'min:1']]);

        return GameResource::collection(
            $this->merchant($request)->games()
                ->withCount('orderItems')
                ->orderByDesc('id')
                ->paginate(10)
        );
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $this->validatedGame($request);

        $game = DB::transaction(function () use ($request, $validated): Game {
            $game = $this->merchant($request, lock: true)->games()->create($this->gameFields($validated));
            $this->saveRelations($game, $validated);
            $request->user()->operateRecords()->create(['log' => "新增遊戲 #{$game->id}。"]);

            return $game;
        }, 3);

        return $this->gameResource($game)->response()->setStatusCode(201);
    }

    public function update(Request $request, int $id): GameResource
    {
        $game = DB::transaction(function () use ($request, $id): Game {
            $game = $this->lockedGame($request, $id);
            $validated = $this->validatedGame($request, editing: true);
            $game->update($this->gameFields($validated));
            $this->saveRelations($game, $validated);
            $action = match (true) {
                ! $game->wasChanged('is_listed') => '編輯遊戲',
                $game->is_listed => '啟用遊戲上架',
                default => '下架遊戲',
            };
            $request->user()->operateRecords()->create(['log' => "{$action} #{$game->id}。"]);

            return $game;
        }, 3);

        return $this->gameResource($game);
    }

    public function media(Request $request, int $id): JsonResponse
    {
        $game = $this->merchant($request)->games()->findOrFail($id);

        return response()->json(['data' => $game->media()->orderBy('url_no')->get()]);
    }

    public function storeMedia(Request $request, int $id): JsonResponse
    {
        $validated = $this->validatedMedia($request);

        $media = DB::transaction(function () use ($request, $id, $validated): Media {
            $game = $this->lockedGame($request, $id);
            $urlNo = $this->appendMedia($game, $validated['type'], $validated['url']);
            $this->recordMediaChange($request, $game, $urlNo, '新增');

            return $game->media()->where('url_no', $urlNo)->firstOrFail();
        }, 3);

        return response()->json(['data' => $media], 201);
    }

    public function updateMedia(Request $request, int $id, int $urlNo): JsonResponse
    {
        $validated = $this->validatedMedia($request, editing: true);

        $media = DB::transaction(function () use ($request, $id, $urlNo, $validated): Media {
            $game = $this->lockedGame($request, $id);
            $query = $game->media()->where('url_no', $urlNo);
            abort_if($query->update($validated) === 0, 404, '找不到這筆媒體。');
            $this->recordMediaChange($request, $game, $urlNo, '修改');

            return $query->firstOrFail();
        }, 3);

        return response()->json(['data' => $media]);
    }

    public function destroyMedia(Request $request, int $id, int $urlNo): Response
    {
        DB::transaction(function () use ($request, $id, $urlNo): void {
            $game = $this->lockedGame($request, $id);
            abort_if($game->media()->where('url_no', $urlNo)->delete() === 0, 404, '找不到這筆媒體。');
            $this->recordMediaChange($request, $game, $urlNo, '刪除');
        }, 3);

        return response()->noContent();
    }

    private function validatedMedia(Request $request, bool $editing = false): array
    {
        return $request->validate([
            'type' => [$editing ? 'required_without:url' : 'required', 'in:image,video'],
            'url' => [$editing ? 'required_without:type' : 'required', 'string', 'url:http,https', 'max:2048'],
        ], [
            'type.in' => '媒體類型須為圖片或影片。',
            'url.url' => '請輸入有效的 HTTP 或 HTTPS 媒體網址。',
        ]);
    }

    private function lockedGame(Request $request, int $id): Game
    {
        return $this->merchant($request, lock: true)->games()->lockForUpdate()->findOrFail($id);
    }

    private function recordMediaChange(Request $request, Game $game, int $urlNo, string $action): void
    {
        $game->update(['last_update' => now()]);
        $request->user()->operateRecords()->create(['log' => "{$action}遊戲 #{$game->id} 的媒體 #{$urlNo}。"]);
    }

    private function validatedGame(Request $request, bool $editing = false): array
    {
        $required = $editing ? ['sometimes', 'required'] : ['required'];

        return $request->validate([
            'merchant_id' => ['prohibited'],
            'seller_id' => ['prohibited'],
            'last_update' => ['prohibited'],

            'category_id' => [
                ...$required,
                'integer',
                'exists:categories,id',
            ],
            'name' => [
                ...$required,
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
                ...$required,
                'date',
            ],
            'version' => [
                ...$required,
                'string',
                'max:50',
                'regex:/\S/u',
            ],
            'price' => [
                ...$required,
                'numeric',
                'decimal:0,2',
                'min:0',
                'max:9999999999.99',
            ],
            'age_rate' => [
                ...$required,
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
                'exists:tags,id',
            ],
            'is_listed' => ['sometimes', 'boolean'],
            'cover_url' => ['sometimes', 'nullable', 'url:http,https', 'max:2048'],
            'languages' => ['sometimes', 'array', 'list', 'max:50'],
            'languages.*' => ['required', 'string', 'distinct', 'max:50'],
            'platforms' => ['sometimes', 'array', 'list', 'max:30'],
            'platforms.*' => ['required', 'string', 'distinct', 'max:50'],
            'requirements' => ['sometimes', 'array', 'list', 'max:20'],
            'requirements.*' => ['required', 'array:type,os,cpu,ram,gpu,storage,others'],
            'requirements.*.type' => ['required', 'in:minimum,recommended'],
            'requirements.*.os' => ['required', 'string', 'max:255'],
            'requirements.*.cpu' => ['required', 'string', 'max:255'],
            'requirements.*.ram' => ['required', 'string', 'max:255'],
            'requirements.*.gpu' => ['required', 'string', 'max:255'],
            'requirements.*.storage' => ['required', 'string', 'max:255'],
            'requirements.*.others' => ['nullable', 'array', 'max:20'],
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
            'cover_url.url' => '請輸入有效的 HTTP 或 HTTPS 封面網址。',
        ]);
    }

    private function gameFields(array $validated): array
    {
        $fields = Arr::only($validated, [
            'category_id', 'name', 'description', 'publish_at', 'version', 'price', 'age_rate', 'is_listed',
        ]);

        if (isset($fields['publish_at'])) {
            $fields['publish_at'] = Carbon::parse($fields['publish_at'])->utc();
        }

        return [...$fields, 'last_update' => now()];
    }

    private function merchant(Request $request, bool $lock = false): Merchant
    {
        $member = $request->user()->merchantMember()->when($lock, fn ($query) => $query->lockForUpdate())
            ->with('merchant')->first();

        abort_unless($member?->merchant, 403, '找不到帳號所屬的商家。');

        return $member->merchant;
    }

    private function saveRelations(Game $game, array $validated): void
    {
        if (isset($validated['tag_ids'])) {
            $game->tags()->sync($validated['tag_ids']);
        }

        if (array_key_exists('cover_url', $validated)) {
            $this->saveCover($game, $validated['cover_url']);
        }

        $timestamp = now();
        foreach (['languages' => 'language', 'platforms' => 'platform'] as $field => $column) {
            if (isset($validated[$field])) {
                $table = DB::table("game_{$field}");
                $table->where('game_id', $game->id)->delete();
                $table->insert(array_map(fn (string $value) => [
                    'game_id' => $game->id,
                    $column => $value,
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp,
                ], $validated[$field]));
            }
        }

        if (isset($validated['requirements'])) {
            $requirements = DB::table('requirements');
            $requirements->where('game_id', $game->id)->delete();
            $requirements->insert(array_map(
                fn (array $row, int $index) => [
                    ...$row,
                    'game_id' => $game->id,
                    'requirement_id' => $index + 1,
                    'others' => isset($row['others']) ? json_encode($row['others'], JSON_THROW_ON_ERROR) : null,
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp,
                ],
                $validated['requirements'],
                array_keys($validated['requirements'])
            ));
        }
    }

    private function saveCover(Game $game, ?string $url): void
    {
        $media = DB::table('media')->where('game_id', $game->id);
        $coverNumber = (clone $media)->where('type', 'image')->min('url_no');

        if ($coverNumber !== null) {
            $cover = $media->where('url_no', $coverNumber);
            if ($url === null) {
                $cover->delete();
            } else {
                $cover->update(['url' => $url, 'updated_at' => now()]);
            }
        } elseif ($url !== null) {
            $this->appendMedia($game, 'image', $url);
        }
    }

    private function appendMedia(Game $game, string $type, string $url): int
    {
        $urlNo = ((int) $game->media()->max('url_no')) + 1;
        $now = now();

        DB::table('media')->insert([
            'game_id' => $game->id,
            'url_no' => $urlNo,
            'type' => $type,
            'url' => $url,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $urlNo;
    }

    private function gameResource(Game $game): GameResource
    {
        $game->load(['category', 'tags', 'merchant', 'media', 'requirements'])->loadCount('orderItems');

        return new GameResource($game);
    }
}
