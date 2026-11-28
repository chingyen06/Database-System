<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ReportResource;
use App\Models\Admin;
use App\Models\OperateRecord;
use App\Models\Report;
use App\Models\Reporter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Laravel\Sanctum\PersonalAccessToken;

class ReportController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate(['page' => ['sometimes', 'integer', 'min:1']]);
        $identity = $this->reporterIdentity($request);

        return ReportResource::collection(
            Report::query()
                ->with('reporter')
                ->whereHas('reporter', fn ($query) => $query->where($identity))
                ->latest('id')
                ->paginate(10)
        );
    }

    public function store(Request $request): JsonResponse
    {
        $identity = $this->reporterIdentity($request);
        $validated = $request->validate(['content' => ['required', 'string', 'max:4000']]);

        $report = DB::transaction(function () use ($identity, $validated): Report {
            $initialHandler = Admin::query()
                ->where('is_active', true)
                ->orderBy('user_id')
                ->sharedLock()
                ->first();
            abort_unless($initialHandler !== null, 503, '目前沒有可分派的管理員，請稍後再試。');

            $reporter = Reporter::firstOrCreate($identity);

            $report = $reporter->reports()->create([
                'content' => $validated['content'],
                'status' => Report::PENDING,
                'datetime' => now(),
            ])->setRelation('reporter', $reporter);

            $report->admin()->attach($initialHandler->user_id);

            return $report;
        }, 3);

        return (new ReportResource($report))->response()->setStatusCode(201);
    }

    public function adminIndex(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'page' => ['sometimes', 'integer', 'min:1'],
            'status' => ['sometimes', Rule::in([Report::PENDING, Report::IN_PROGRESS, Report::RESOLVED])],
        ]);

        $admin = $request->attributes->get(Admin::class);

        return ReportResource::collection(
            Report::query()->with(['reporter', 'admin:user_id,name'])
                ->when(isset($validated['status']), fn ($query) => $query->where('status', $validated['status']))
                ->latest('id')->paginate(10)
        )->additional(['meta' => ['can_manage_admins' => $admin->level === Admin::SUPER_ADMIN]]);
    }

    public function adminShow(Request $request, int $id): ReportResource
    {
        $report = Report::query()->with(['reporter', 'admin:user_id,name', 'activity'])->findOrFail($id);
        $admin = $request->attributes->get(Admin::class);
        OperateRecord::recordViews($admin->user_id, $report->activity->modelKeys());

        return new ReportResource($report);
    }

    public function adminUpdate(Request $request, int $id): ReportResource
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in([Report::IN_PROGRESS, Report::RESOLVED])],
            'result' => ['required_if:status,'.Report::RESOLVED, 'nullable', 'string', 'max:4000'],
        ]);

        $report = DB::transaction(function () use ($request, $id, $validated): Report {
            $admin = $request->user()->admin()->lockForUpdate()->first();
            abort_unless($admin?->is_active, 403, '管理員帳號無法使用。');

            $report = Report::query()->lockForUpdate()->findOrFail($id);
            $current = $report->status;
            $next = match ($current) {
                Report::PENDING => Report::IN_PROGRESS,
                Report::IN_PROGRESS => Report::RESOLVED,
                default => null,
            };
            abort_unless($validated['status'] === $next, 409, '案件狀態已變更，請重新載入。');

            $report->update([
                'status' => $next,
                'result' => $next === Report::RESOLVED ? $validated['result'] : null,
            ]);
            $report->admin()->syncWithoutDetaching([$admin->user_id]);
            $report->activity()->create([
                'user_id' => $admin->user_id,
                'datetime' => now(),
                'log' => $next === Report::RESOLVED ? '已結案。' : '已受理案件。',
            ]);

            return $report;
        }, 3);

        return new ReportResource($report->load(['reporter', 'admin:user_id,name', 'activity']));
    }

    private function reporterIdentity(Request $request): array
    {
        $user = $request->user();
        $token = $user->currentAccessToken();
        abort_unless($token instanceof PersonalAccessToken, 403, '請先登入玩家或賣家帳號。');

        if ($token->can('shop') && $user->player()->exists()) {
            return ['player_id' => $user->id];
        }

        abort_unless($token->can('merchant') && $user->merchantMember()->exists(), 403, '此帳號無法提交回報。');

        return ['merchant_member_id' => $user->id];
    }
}
