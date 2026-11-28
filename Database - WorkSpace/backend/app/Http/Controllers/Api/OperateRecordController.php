<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\OperateRecordResource;
use App\Models\Admin;
use App\Models\OperateRecord;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class OperateRecordController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'user_id' => ['sometimes', 'integer', 'min:1'],
            'scope' => ['sometimes', 'in:general,report'],
        ]);
        $scope = $validated['scope'] ?? null;

        $records = OperateRecord::query()
            ->when(isset($validated['user_id']), fn ($query) => $query->where('user_id', $validated['user_id']))
            ->when($scope === 'general', fn ($query) => $query->whereNull('report_id'))
            ->when($scope === 'report', fn ($query) => $query->whereNotNull('report_id'))
            ->latest('datetime')
            ->orderByDesc('id')
            ->paginate($validated['per_page'] ?? 10)
            ->withQueryString();

        $admin = $request->attributes->get(Admin::class);
        OperateRecord::recordViews($admin->user_id, $records->getCollection()->modelKeys());

        return OperateRecordResource::collection($records);
    }

    public function show(Request $request, int $id): OperateRecordResource
    {
        $record = OperateRecord::query()->findOrFail($id);
        $admin = $request->attributes->get(Admin::class);
        OperateRecord::recordViews($admin->user_id, [$record->id]);

        return new OperateRecordResource($record->load('viewers:user_id,name'));
    }
}
