<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\MerchantResource;
use App\Models\Merchant;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class MerchantController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'page' => 'sometimes|integer|min:1',
            'per_page' => 'sometimes|integer|min:1|max:100',
            'search' => 'sometimes|string|max:255',
        ]);
        $perPage = $validated['per_page'] ?? 10;

        $merchants = Merchant::query()
            ->withCount(['games' => fn ($query) => $query->inStore()])
            ->when(
                isset($validated['search']),
                function ($query) use ($validated) {
                    $query->where('name', 'like', '%' . $validated['search'] . '%');
                }
            )
            ->orderBy('id', 'asc')
            ->paginate($perPage)
            ->withQueryString();

        return MerchantResource::collection($merchants);
    }

    public function show(int $id): MerchantResource
    {
        $merchant = Merchant::query()
            ->withCount(['games' => fn ($query) => $query->inStore()])
            ->findOrFail($id);

        return new MerchantResource($merchant);
    }
}
