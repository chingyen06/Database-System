<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class OrderController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'page' => 'sometimes|integer|min:1',
            'per_page' => 'sometimes|integer|min:1|max:100',
        ]);

        $orders = Order::query()
            ->where('player_id', $request->user()->id)
            ->with('orderItems.game')
            ->orderByDesc('datetime')
            ->orderByDesc('id')
            ->paginate($validated['per_page'] ?? 10)
            ->withQueryString();

        return OrderResource::collection($orders);
    }

    public function show(Request $request, int $id): OrderResource
    {
        $order = Order::query()
            ->where('player_id', $request->user()->id)
            ->with('orderItems.game')
            ->findOrFail($id);

        return new OrderResource($order);
    }
}
