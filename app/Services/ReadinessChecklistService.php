<?php

namespace App\Services;

use App\DTOs\ReadinessItemDTO;
use App\DTOs\WorkspaceContextDTO;
use App\Enums\Goza\GozaApplicationStatus;
use App\Models\FestivalEdition;
use App\Models\GozaApplication;
use App\Models\LayoutMap;
use App\Models\Timetable;
use App\Models\TimetableLane;
use App\Repositories\Contracts\GozaApplicationRepositoryInterface;

class ReadinessChecklistService
{
    public function __construct(
        protected GozaApplicationRepositoryInterface $gozaApplicationRepository,
        protected GozaPlacementValidationService $placementValidationService,
        protected GozaExtinguisherCalculatorService $extinguisherCalculatorService,
        protected EquipmentRequirementAggregationService $equipmentRequirementService,
    ) {}

    /**
     * 準備モード用の完了度チェックリストと達成率を算出
     *
     * @return array{items: array<int, ReadinessItemDTO>, score_percent: int}
     */
    public function evaluate(WorkspaceContextDTO $context): array
    {
        $timetable = $context->timetable;
        $edition = $context->edition;

        $items = [
            $this->evaluateLanes($timetable),
            $this->evaluateTasksAndStaff($timetable),
            $this->evaluateGozaApplications($edition),
            $this->evaluateLayoutsAndConstraints($timetable, $edition),
            $this->evaluateExtinguishers($timetable),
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

    protected function evaluateLanes(?Timetable $timetable): ReadinessItemDTO
    {
        if (! $timetable) {
            return new ReadinessItemDTO(
                key: 'lanes',
                category: '運行編成',
                icon: '🏷️',
                title: '運行日程・担当班編成',
                status: 'action',
                summary: '運行日程が未登録です。まず開催日を登録してください。',
                actionLabel: '運行日程を登録',
                actionUrl: route('timetables.index'),
                issueCount: 1,
            );
        }

        $lanes = $timetable->timetableLanes()
            ->with('lane:id,lane_type')
            ->get(['id', 'lane_id', 'lead_staff_id']);
        $laneCount = $lanes->count();
        $requiredLeadLanes = $lanes->filter(fn (TimetableLane $tl): bool => $tl->lane_type_enum->requiresLeadForReadiness());
        $missingLeadCount = $requiredLeadLanes->whereNull('lead_staff_id')->count();

        if ($laneCount === 0) {
            return new ReadinessItemDTO(
                key: 'lanes',
                category: '運行編成',
                icon: '🏷️',
                title: '担当班編成・班長任命',
                status: 'action',
                summary: "{$timetable->name} に担当班がまだ編成されていません。",
                actionLabel: '担当班を編成',
                actionUrl: route('timetables.lanes.index', $timetable),
                issueCount: 1,
            );
        }

        if ($missingLeadCount > 0) {
            $requiredCount = $requiredLeadLanes->count();

            return new ReadinessItemDTO(
                key: 'lanes',
                category: '運行編成',
                icon: '🏷️',
                title: '担当班編成・班長任命',
                status: 'warning',
                summary: "終日担当 {$requiredCount}班中、{$missingLeadCount}班で班長が未指名です。",
                actionLabel: '班長を設定',
                actionUrl: route('timetables.lanes.index', $timetable),
                issueCount: $missingLeadCount,
            );
        }

        return new ReadinessItemDTO(
            key: 'lanes',
            category: '運行編成',
            icon: '🏷️',
            title: '担当班編成・班長任命',
            status: 'ok',
            summary: "全{$laneCount}班・班長指名が完了しています。",
            actionLabel: '編成を見る',
            actionUrl: route('timetables.lanes.index', $timetable),
            issueCount: 0,
        );
    }

    protected function evaluateTasksAndStaff(?Timetable $timetable): ReadinessItemDTO
    {
        if (! $timetable) {
            return new ReadinessItemDTO(
                key: 'tasks',
                category: '人員配置',
                icon: '👥',
                title: 'タスク計画・人員配置',
                status: 'warning',
                summary: '対象運行日が選択されていません。',
                actionLabel: '運行一覧へ',
                actionUrl: route('timetables.index'),
                issueCount: 0,
            );
        }

        $tasks = $timetable->tasks()
            ->where('status', '!=', 'cancelled')
            ->with(['assignments'])
            ->get();

        if ($tasks->isEmpty()) {
            return new ReadinessItemDTO(
                key: 'tasks',
                category: '人員配置',
                icon: '📝',
                title: 'タスク計画・人員配置',
                status: 'action',
                summary: '作業タスクがまだ登録されていません。',
                actionLabel: 'タスクを登録',
                actionUrl: route('timetables.tasks.index', $timetable),
                issueCount: 1,
            );
        }

        $shortageTasks = $tasks->filter(fn ($t): bool => ! $t->is_satisfied);
        $shortageTaskCount = $shortageTasks->count();
        $shortagePeople = (int) $shortageTasks->sum('shortage_count');

        if ($shortageTaskCount > 0) {
            return new ReadinessItemDTO(
                key: 'tasks',
                category: '人員配置',
                icon: '👥',
                title: 'タスク計画・人員配置',
                status: 'action',
                summary: "全{$tasks->count()}件中 {$shortageTaskCount}件で人員不足（延べ {$shortagePeople}名不足）。",
                actionLabel: '人員を配置',
                actionUrl: route('timetables.assignments', $timetable),
                issueCount: $shortageTaskCount,
            );
        }

        return new ReadinessItemDTO(
            key: 'tasks',
            category: '人員配置',
            icon: '👥',
            title: 'タスク計画・人員配置',
            status: 'ok',
            summary: "全{$tasks->count()}タスクの必要人員が充足しています。",
            actionLabel: '配置を確認',
            actionUrl: route('timetables.assignments', $timetable),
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

    protected function evaluateLayoutsAndConstraints(?Timetable $timetable, ?FestivalEdition $edition): ReadinessItemDTO
    {
        if (! $timetable) {
            return new ReadinessItemDTO(
                key: 'layouts',
                category: '会場配置',
                icon: '🗺️',
                title: '会場配置・制約チェック',
                status: 'warning',
                summary: '対象運行日が未選択です。',
                actionLabel: '運行一覧へ',
                actionUrl: route('timetables.index'),
                issueCount: 0,
            );
        }

        $validation = $this->placementValidationService->validateForTimetable($timetable);
        $avoidCount = (int) ($validation['summary']['avoid_count'] ?? 0);
        $screenWarnCount = (int) ($validation['summary']['screen_warning_count'] ?? 0);

        $unplacedApprovedCount = 0;
        if ($edition) {
            $mapIds = LayoutMap::query()->where('timetable_id', $timetable->id)->pluck('id');
            $unplacedApprovedCount = GozaApplication::query()
                ->where('festival_edition_id', $edition->id)
                ->where('status', GozaApplicationStatus::Approved->value)
                ->whereDoesntHave('layoutItems', fn ($q) => $q->whereIn('layout_map_id', $mapIds))
                ->count();
        }

        $issueCount = $avoidCount + $screenWarnCount + $unplacedApprovedCount;

        if ($avoidCount > 0 || $screenWarnCount > 0) {
            return new ReadinessItemDTO(
                key: 'layouts',
                category: '会場配置',
                icon: '⚠️',
                title: '会場配置・制約チェック',
                status: 'action',
                summary: "相性NG {$avoidCount}件 ／ 三方幕不足 {$screenWarnCount}件"
                    .($unplacedApprovedCount > 0 ? " ／ 未配置 {$unplacedApprovedCount}件" : ''),
                actionLabel: '制約を確認',
                actionUrl: route('timetables.goza.extinguishers.index', $timetable),
                issueCount: $issueCount,
            );
        }

        if ($unplacedApprovedCount > 0) {
            return new ReadinessItemDTO(
                key: 'layouts',
                category: '会場配置',
                icon: '🗺️',
                title: '会場配置・制約チェック',
                status: 'warning',
                summary: "確定出店申込のうち {$unplacedApprovedCount}件がコマ未配置です。",
                actionLabel: '配置一覧へ',
                actionUrl: route('timetables.layouts.index', $timetable),
                issueCount: $unplacedApprovedCount,
            );
        }

        return new ReadinessItemDTO(
            key: 'layouts',
            category: '会場配置',
            icon: '🗺️',
            title: '会場配置・制約チェック',
            status: 'ok',
            summary: '相性NG・三方幕不足・未配置の課題はありません。',
            actionLabel: '配置・図面を見る',
            actionUrl: route('timetables.layouts.index', $timetable),
            issueCount: 0,
        );
    }

    protected function evaluateExtinguishers(?Timetable $timetable): ReadinessItemDTO
    {
        if (! $timetable) {
            return new ReadinessItemDTO(
                key: 'extinguishers',
                category: '安全防災',
                icon: '🧯',
                title: '消火器本数算定',
                status: 'warning',
                summary: '対象運行日が未選択です。',
                actionLabel: '運行一覧へ',
                actionUrl: route('timetables.index'),
                issueCount: 0,
            );
        }

        $screenData = $this->extinguisherCalculatorService->getScreenData($timetable);
        $eligibleCount = $screenData['eligible_items']->count();
        $allocationsCount = $screenData['allocations']->count();

        if ($eligibleCount > 0 && $allocationsCount === 0) {
            return new ReadinessItemDTO(
                key: 'extinguishers',
                category: '安全防災',
                icon: '🧯',
                title: '消火器本数算定',
                status: 'action',
                summary: "火気対象ブース {$eligibleCount}件に対し、消火器算定が未実行です。",
                actionLabel: '4ルール算定へ',
                actionUrl: route('timetables.goza.extinguishers.index', $timetable),
                issueCount: 1,
            );
        }

        return new ReadinessItemDTO(
            key: 'extinguishers',
            category: '安全防災',
            icon: '🧯',
            title: '消火器本数算定',
            status: 'ok',
            summary: $allocationsCount > 0
                ? "火気対象 {$eligibleCount}件に対し {$allocationsCount}本を算定済みです。"
                : '火気対象ブースはありません（算定完了）。',
            actionLabel: '配布計画を見る',
            actionUrl: route('timetables.goza.extinguishers.index', $timetable),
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
