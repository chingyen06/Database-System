<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ReportResource;
use App\Models\Admin;
use App\Models\Report;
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

        return ReportResource::collection(
            Report::query()->where($this->reporter($request))->latest('id')->paginate(10)
        );
    }

    public function store(Request $request): JsonResponse
    {
        $reporter = $this->reporter($request);
        $validated = $request->validate(['content' => ['required', 'string', 'max:4000']]);

        $report = Report::create([
            ...$reporter,
            'content' => $validated['content'],
            'status' => Report::PENDING,
            'datetime' => now(),
        ]);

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
            Report::query()->when(isset($validated['status']), fn ($query) => $query->where('status', $validated['status']))
                ->latest('id')->paginate(10)
        )->additional(['meta' => ['can_manage_admins' => $admin->level === Admin::SUPER_ADMIN]]);
    }

    public function adminShow(int $id): ReportResource
    {
        return new ReportResource(Report::query()->with('activity')->findOrFail($id));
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
            $record = $report->activity()->create([
                'user_id' => $admin->user_id,
                'datetime' => now(),
                'log' => $next === Report::RESOLVED ? '已結案。' : '已受理案件。',
            ]);
            $record->admin()->attach($admin->user_id);

            return $report;
        }, 3);

        return new ReportResource($report->load('activity'));
    }

    private function reporter(Request $request): array
    {
        $user = $request->user();
        $token = $user->currentAccessToken();
        abort_unless($token instanceof PersonalAccessToken, 403, '請先登入玩家或賣家帳號。');

        if ($token->can('shop') && $user->player()->exists()) {
            return ['reporter_role' => 'player', 'player_id' => $user->id];
        }

        abort_unless($token->can('merchant') && $user->merchantMember()->exists(), 403, '此帳號無法提交回報。');

        return ['reporter_role' => 'merchant_member', 'merchant_member_id' => $user->id];
    }
}
