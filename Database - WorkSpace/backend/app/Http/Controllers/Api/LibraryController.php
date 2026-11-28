<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\GameResource;
use App\Http\Resources\LibraryResource;
use App\Models\Friend;
use App\Models\Library;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class LibraryController extends Controller
{
    public function show(Request $request, int $id): LibraryResource
    {
        $this->authorizeViewer($request, $id);

        $library = Library::query()
            ->with('player:user_id,name')
            ->withCount('games')
            ->findOrFail($id);

        return new LibraryResource($library);
    }

    public function games(Request $request, int $id): AnonymousResourceCollection
    {
        $this->authorizeViewer($request, $id);

        $validated = $request->validate([
            'page' => 'sometimes|integer|min:1',
            'per_page' => 'sometimes|integer|min:1|max:100',
            'search' => 'sometimes|string|max:255',
        ]);

        $library = Library::query()->findOrFail($id);

        $games = $library->games()
            ->withCount('orderItems')
            ->with([
                'category:id,name',
                'tags:id,name',
                'media',
                'merchant:id,name',
            ])
            ->when(isset($validated['search']), function ($query) use ($validated) {
                $query->whereLike('games.name', '%'.$validated['search'].'%');
            })
            ->orderBy('games.id', 'asc')
            ->paginate($validated['per_page'] ?? 10)
            ->withQueryString();

        return GameResource::collection($games);
    }

    private function authorizeViewer(Request $request, int $ownerId): void
    {
        $user = $request->user();
        abort_unless($user->player()->exists(), 403, '請先登入玩家帳號。');
        $viewerId = (int) $user->id;

        abort_unless(
            $viewerId === $ownerId || Friend::query()->between($viewerId, $ownerId)->count() === 2,
            403,
            '只有本人及已接受邀請的好友可以查看這個遊戲庫。'
        );
    }
}
