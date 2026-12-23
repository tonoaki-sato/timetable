<?php

namespace App\Services;

use App\DTOs\ReadinessItemDTO;
use App\DTOs\WorkspaceContextDTO;
use App\Enums\SiteMapType;
use App\Models\BoothFacilityMaster;
use App\Models\FestivalEdition;
use App\Models\SiteMap;
use App\Models\Timetable;
use App\Models\TimetableLane;
use App\Repositories\Contracts\GozaApplicationRepositoryInterface;
use App\Repositories\Contracts\TaskRepositoryInterface;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class ReadinessChecklistService
{
    protected TaskRepositoryInterface $taskRepository;

    public function __construct(
        protected GozaApplicationRepositoryInterface $gozaApplicationRepository,
        protected EquipmentRequirementAggregationService $equipmentRequirementService,
        ?TaskRepositoryInterface $taskRepository = null,
    ) {
        $this->taskRepository = $taskRepository ?? app(TaskRepositoryInterface::class);
    }

    /**
     * 準備モード用の完了度チェックリストと達成率を算出
     *
     * @return array{items: array<int, ReadinessItemDTO>, score_percent: int}
     */
    public function evaluate(WorkspaceContextDTO $context): array
    {
        $edition = $context->edition;
        $editionTimetables = $context->editionTimetables;
        $preferredTimetable = $context->timetable ?? $editionTimetables->first();

        $items = [
            $this->evaluateLanes($editionTimetables, $edition, $preferredTimetable),
            $this->evaluateTasks($editionTimetables, $edition, $preferredTimetable),
            $this->evaluateGozaApplications($edition),
            $this->evaluateLayouts($edition),
            $this->evaluateEquipments($edition),
        ];

        $total = count($items);
        $okCount = count(array_filter($items, static fn (ReadinessItemDTO $item): bool => $item->isOk()));
        $scorePercent = $total > 0 ? (int) round(($okCount / $total) * 100) : 100;

        return [
            'items' => $items,
            'score_percent' => $scorePercent,
        ];
    }

    /**
     * @param  Collection<int, Timetable>  $timetables
     */
    protected function evaluateLanes(Collection $timetables, ?FestivalEdition $edition, ?Timetable $preferredTimetable): ReadinessItemDTO
    {
        if ($timetables->isEmpty()) {
            $prefix = $edition !== null ? "{$edition->name} に" : '';

            return new ReadinessItemDTO(
                key: 'lanes',
                category: '運行編成',
                icon: '🏷️',
                title: '運行日程・担当班編成',
                status: 'action',
                summary: "{$prefix}運行日程が未登録です。まず開催日を登録してください。",
                actionLabel: '運行日程を登録',
                actionUrl: route('timetables.index'),
                issueCount: 1,
            );
        }

        $timetableIds = $timetables->pluck('id')->map(static fn ($id): int => (int) $id)->all();
        $lanesByTimetable = TimetableLane::query()
            ->whereIn('timetable_id', $timetableIds)
            ->with('lane:id,lane_type')
            ->get(['id', 'timetable_id', 'lane_id', 'lead_staff_id'])
            ->groupBy('timetable_id');

        $totalLaneCount = 0;
        $totalRequiredLeadCount = 0;
        $totalMissingLeadCount = 0;
        $firstEmptyTimetable = null;
        $emptyTimetableCount = 0;
        $firstMissingLeadTimetable = null;

        foreach ($timetables as $timetable) {
            $lanes = $lanesByTimetable->get($timetable->id, collect());
            $laneCount = $lanes->count();
            $totalLaneCount += $laneCount;

            if ($laneCount === 0) {
                $emptyTimetableCount++;
                $firstEmptyTimetable ??= $timetable;

                continue;
            }

            $requiredLeadLanes = $lanes->filter(fn (TimetableLane $tl): bool => $tl->lane_type_enum->requiresLeadForReadiness());
            $missingLeadCount = $requiredLeadLanes->whereNull('lead_staff_id')->count();
            $totalRequiredLeadCount += $requiredLeadLanes->count();
            $totalMissingLeadCount += $missingLeadCount;

            if ($missingLeadCount > 0) {
                $firstMissingLeadTimetable ??= $timetable;
            }
        }

        if ($firstEmptyTimetable !== null) {
            return new ReadinessItemDTO(
                key: 'lanes',
                category: '運行編成',
                icon: '🏷️',
                title: '担当班編成・班長任命',
                status: 'action',
                summary: $emptyTimetableCount > 1
                    ? "{$firstEmptyTimetable->name} など {$emptyTimetableCount}日程に担当班がまだ編成されていません。"
                    : "{$firstEmptyTimetable->name} に担当班がまだ編成されていません。",
                actionLabel: '担当班を編成',
                actionUrl: route('timetables.lanes.index', $firstEmptyTimetable),
                issueCount: $emptyTimetableCount,
            );
        }

        if ($firstMissingLeadTimetable !== null && $totalMissingLeadCount > 0) {
            return new ReadinessItemDTO(
                key: 'lanes',
                category: '運行編成',
                icon: '🏷️',
                title: '担当班編成・班長任命',
                status: 'warning',
                summary: "終日担当 {$totalRequiredLeadCount}班中、{$totalMissingLeadCount}班で班長が未指名です（{$firstMissingLeadTimetable->name} ほか）。",
                actionLabel: '班長を設定',
                actionUrl: route('timetables.lanes.index', $firstMissingLeadTimetable),
                issueCount: $totalMissingLeadCount,
            );
        }

        $targetTimetable = $preferredTimetable ?? $timetables->first();
        $daysCount = $timetables->count();

        return new ReadinessItemDTO(
            key: 'lanes',
            category: '運行編成',
            icon: '🏷️',
            title: '担当班編成・班長任命',
            status: 'ok',
            summary: $daysCount > 1
                ? "全{$daysCount}日程（延べ{$totalLaneCount}班）・班長指名が完了しています。"
                : "全{$totalLaneCount}班・班長指名が完了しています。",
            actionLabel: '編成を見る',
            actionUrl: route('timetables.lanes.index', $targetTimetable),
            issueCount: 0,
        );
    }

    /**
     * @param  Collection<int, Timetable>  $timetables
     */
    protected function evaluateTasks(Collection $timetables, ?FestivalEdition $edition, ?Timetable $preferredTimetable): ReadinessItemDTO
    {
        if ($timetables->isEmpty()) {
            $prefix = $edition !== null ? "{$edition->name} に" : '';

            return new ReadinessItemDTO(
                key: 'tasks',
                category: 'タスク管理',
                icon: '📋',
                title: 'タスク管理',
                status: 'warning',
                summary: "{$prefix}運行日程が未登録です。",
                actionLabel: '運行一覧へ',
                actionUrl: route('timetables.index'),
                issueCount: 0,
            );
        }

        $validTimetables = $timetables->filter(fn (Timetable $t): bool => $t->target_date !== null)->values();
        $minDate = $validTimetables->min(fn (Timetable $t): string => $t->target_date->toDateString());
        $maxDate = $validTimetables->max(fn (Timetable $t): string => $t->target_date->toDateString());

        $statsByDate = ($minDate && $maxDate)
            ? $this->taskRepository->countByDateRangeGroupedByDate(
                Carbon::parse((string) $minDate)->startOfDay(),
                Carbon::parse((string) $maxDate)->startOfDay()
            )
            : [];

        $totalTasksCount = 0;
        $emptyTimetableCount = 0;
        $firstEmptyTimetable = null;
        $unassignedGroupIds = [];
        $firstUnassignedDate = null;

        foreach ($validTimetables as $timetable) {
            $dStr = $timetable->target_date->toDateString();
            $stat = $statsByDate[$dStr] ?? ['count' => 0, 'unassigned_count' => 0, 'unassigned_group_ids' => []];
            $cnt = (int) $stat['count'];
            $totalTasksCount += $cnt;

            if ($cnt === 0) {
                $emptyTimetableCount++;
                $firstEmptyTimetable ??= $timetable;
            }

            if ($stat['unassigned_count'] > 0) {
                $firstUnassignedDate ??= $dStr;
                foreach ($stat['unassigned_group_ids'] as $gid) {
                    $unassignedGroupIds[$gid] = $gid;
                }
            }
        }

        if ($firstEmptyTimetable !== null) {
            return new ReadinessItemDTO(
                key: 'tasks',
                category: 'タスク管理',
                icon: '📝',
                title: 'タスク管理',
                status: 'action',
                summary: $emptyTimetableCount > 1
                    ? "{$firstEmptyTimetable->name} など {$emptyTimetableCount}日程で作業タスクが未登録です。"
                    : "{$firstEmptyTimetable->name} の作業タスクがまだ登録されていません。",
                actionLabel: 'タスクを登録',
                actionUrl: route('tasks.index', ['date' => $firstEmptyTimetable->target_date?->toDateString()]),
                issueCount: $emptyTimetableCount,
            );
        }

        if ($unassignedGroupIds !== []) {
            $unassignedGroupsCount = count($unassignedGroupIds);

            return new ReadinessItemDTO(
                key: 'tasks',
                category: 'タスク管理',
                icon: '⚠️',
                title: 'タスク管理',
                status: 'warning',
                summary: "全{$totalTasksCount}件のタスクが登録済みですが、{$unassignedGroupsCount}件のタスクグループで担当班が未割当です。",
                actionLabel: '担当班を割当',
                actionUrl: route('tasks.index', ['date' => $firstUnassignedDate, 'lanes' => 'unassigned']),
                issueCount: $unassignedGroupsCount,
            );
        }

        $targetTimetable = $preferredTimetable ?? $timetables->first();
        $daysCount = $timetables->count();

        return new ReadinessItemDTO(
            key: 'tasks',
            category: 'タスク管理',
            icon: '📋',
            title: 'タスク管理',
            status: 'ok',
            summary: $daysCount > 1
                ? "全{$daysCount}日程・計{$totalTasksCount}件の作業タスクが登録済みです。"
                : "全{$totalTasksCount}件の作業タスクが登録済みです。",
            actionLabel: 'タスク一覧を見る',
            actionUrl: route('tasks.index', array_filter(['date' => $targetTimetable?->target_date?->toDateString()])),
            issueCount: 0,
        );
    }

    protected function evaluateGozaApplications(?FestivalEdition $edition): ReadinessItemDTO
    {
        if (! $edition) {
            return new ReadinessItemDTO(
                key: 'goza_apps',
                category: 'ござ市募集',
                icon: '📝',
                title: 'ござ市 申込審査・通知',
                status: 'warning',
                summary: '開催回次が未登録です。',
                actionLabel: '回次を登録',
                actionUrl: route('festival-editions.index'),
                issueCount: 1,
            );
        }

        $counts = $this->gozaApplicationRepository->getSummaryCounts($edition->id);
        $pendingReview = (int) ($counts['received'] ?? 0) + (int) ($counts['reviewing'] ?? 0);
        $unconfirmed = (int) ($counts['unconfirmed'] ?? 0);
        $pendingNotification = (int) ($counts['pending_notification'] ?? 0);
        $approved = (int) ($counts['approved'] ?? 0);
        $total = (int) ($counts['total'] ?? 0);

        $issues = $pendingReview + $pendingNotification;
        $url = route('goza.applications.index', ['festival_edition_id' => $edition->id]);

        if ($total === 0) {
            return new ReadinessItemDTO(
                key: 'goza_apps',
                category: 'ござ市募集',
                icon: '📝',
                title: 'ござ市 申込審査・通知',
                status: 'warning',
                summary: "{$edition->year}年の出店申込がまだ0件です。",
                actionLabel: '申込・CSV取込へ',
                actionUrl: $url,
                issueCount: 0,
            );
        }

        if ($pendingReview > 0 || $pendingNotification > 0 || $unconfirmed > 0) {
            $parts = array_filter([
                $pendingReview > 0 ? "審査待ち {$pendingReview}件" : null,
                $unconfirmed > 0 ? "未確認 {$unconfirmed}件" : null,
                $pendingNotification > 0 ? "未通知 {$pendingNotification}件" : null,
            ]);

            return new ReadinessItemDTO(
                key: 'goza_apps',
                category: 'ござ市募集',
                icon: '📝',
                title: 'ござ市 申込審査・通知',
                status: $pendingReview > 0 ? 'action' : 'warning',
                summary: implode(' ／ ', $parts)."（確定 {$approved}件）",
                actionLabel: '申込台帳で対応',
                actionUrl: $url,
                issueCount: max(1, $issues + $unconfirmed),
            );
        }

        return new ReadinessItemDTO(
            key: 'goza_apps',
            category: 'ござ市募集',
            icon: '📝',
            title: 'ござ市 申込審査・通知',
            status: 'ok',
            summary: "確定 {$approved}件の審査・確認・通知が完了しています。",
            actionLabel: '台帳を見る',
            actionUrl: $url,
            issueCount: 0,
        );
    }

    protected function evaluateLayouts(?FestivalEdition $edition): ReadinessItemDTO
    {
        if (! $edition) {
            return new ReadinessItemDTO(
                key: 'layouts',
                category: '会場配置',
                icon: '🗺️',
                title: '会場配置',
                status: 'warning',
                summary: '対象開催回次が未選択です。',
                actionLabel: '開催回次管理へ',
                actionUrl: route('festival-editions.index'),
                issueCount: 0,
            );
        }

        $mastersCount = BoothFacilityMaster::query()
            ->where('festival_edition_id', $edition->id)
            ->count();

        $mastersUrl = route('booth-facility-masters.index', ['festival_edition_id' => $edition->id]);

        if ($mastersCount === 0) {
            return new ReadinessItemDTO(
                key: 'layouts',
                category: 'ブース・設備マスター',
                icon: '🗂️',
                title: 'ブース・設備・白地図配置',
                status: 'warning',
                summary: 'この開催回次のブース・設備マスターがまだ登録されていません。',
                actionLabel: 'マスター管理へ',
                actionUrl: $mastersUrl,
                issueCount: 1,
            );
        }

        $activeMap = SiteMap::query()
            ->where('festival_edition_id', $edition->id)
            ->where('map_type', SiteMapType::BoothFacility->value)
            ->orderByDesc('id')
            ->first();

        $unplacedCount = BoothFacilityMaster::query()
            ->where('festival_edition_id', $edition->id)
            ->whereDoesntHave('siteMapPlacements', function ($q) use ($activeMap): void {
                if ($activeMap !== null) {
                    $q->where('site_map_id', $activeMap->id);
                }
            })
            ->count();

        if ($unplacedCount > 0) {
            return new ReadinessItemDTO(
                key: 'layouts',
                category: 'ブース・設備マスター',
                icon: '🗺️',
                title: 'ブース・設備・白地図配置',
                status: 'warning',
                summary: "ブース・設備 {$mastersCount}件のうち {$unplacedCount}件が白地図未配置です。",
                actionLabel: 'マスター・図面を見る',
                actionUrl: $mastersUrl,
                issueCount: $unplacedCount,
            );
        }

        return new ReadinessItemDTO(
            key: 'layouts',
            category: 'ブース・設備マスター',
            icon: '🗺️',
            title: 'ブース・設備・白地図配置',
            status: 'ok',
            summary: "ブース・設備 {$mastersCount}件の白地図配置が完了しています。",
            actionLabel: 'マスター・図面を見る',
            actionUrl: $mastersUrl,
            issueCount: 0,
        );
    }

    protected function evaluateEquipments(?FestivalEdition $edition): ReadinessItemDTO
    {
        if (! $edition) {
            return new ReadinessItemDTO(
                key: 'equipments',
                category: '資機材調達',
                icon: '📦',
                title: '年次 資機材必要数集計',
                status: 'warning',
                summary: '開催回次が未登録です。',
                actionLabel: '回次管理へ',
                actionUrl: route('festival-editions.index'),
                issueCount: 0,
            );
        }

        $agg = $this->equipmentRequirementService->aggregateForEdition($edition);
        $summary = $agg['summary'];
        $url = route('equipments.requirements.index', ['festival_edition_id' => $edition->id]);

        if ($summary->totalRequiredItemCount === 0) {
            return new ReadinessItemDTO(
                key: 'equipments',
                category: '資機材調達',
                icon: '📦',
                title: '年次 資機材必要数集計',
                status: 'warning',
                summary: 'この開催回次で使用予定の資機材がまだ集計されていません。',
                actionLabel: '必要数一覧を見る',
                actionUrl: $url,
                issueCount: 1,
            );
        }

        return new ReadinessItemDTO(
            key: 'equipments',
            category: '資機材調達',
            icon: '📦',
            title: '年次 資機材必要数集計',
            status: 'ok',
            summary: "{$summary->totalRequiredItemCount}品目・計 {$summary->totalRequiredQuantity}点（自前 {$summary->committeeTotalQuantity} ／ レンタル {$summary->rentalTotalQuantity}）を集計済みです。",
            actionLabel: '必要数一覧を見る',
            actionUrl: $url,
            issueCount: 0,
        );
    }
}
