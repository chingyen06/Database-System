<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\GameResource;
use App\Http\Resources\LibraryResource;
use App\Models\Library;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class LibraryController extends Controller
{
    public function show(int $id): LibraryResource
    {
        $library = Library::query()
            ->withCount('games')
            ->findOrFail($id);

        return new LibraryResource($library);
    }

    public function games(Request $request, int $id): AnonymousResourceCollection
    {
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
}
