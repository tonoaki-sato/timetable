<?php

namespace App\Services;

use App\DTOs\PdfReport\PdfReportCatalogItemDTO;
use App\DTOs\PdfReport\PdfReportCenterDataDTO;
use App\DTOs\PdfReport\PdfReportGroupDTO;
use App\Enums\PdfReportCategory;
use App\Enums\PdfReportKey;
use App\Models\EditionPdfSnapshot;
use App\Models\EditionSection;
use App\Models\Equipment;
use App\Models\FestivalEdition;
use App\Models\GozaApplication;
use App\Models\OrganizationUnit;
use App\Models\RentalOrder;
use App\Models\Schedule;
use App\Models\SiteMap;
use App\Models\Staff;
use App\Models\Timetable;
use App\Models\User;
use App\Models\VisitorMap;
use App\Repositories\Contracts\EditionPdfSnapshotRepositoryInterface;
use App\Repositories\Contracts\PdfReportMetricsRepositoryInterface;

class PdfReportCatalogService
{
    public function __construct(
        protected EditionPdfSnapshotRepositoryInterface $snapshotRepository,
        protected PdfReportMetricsRepositoryInterface $metricsRepository,
    ) {}

    /**
     * 帳票センター画面用の全集約データを構築
     *
     * @param  array<string, mixed>  $query
     */
    public function buildCenterData(
        FestivalEdition $edition,
        User $user,
        array $query = [],
    ): PdfReportCenterDataDTO {
        $staffScope = ($query['staff_scope'] ?? 'edition') === 'all' ? 'all' : 'edition';
        $targetDate = isset($query['target_date']) && is_string($query['target_date']) && trim($query['target_date']) !== '' && $query['target_date'] !== 'all'
            ? trim($query['target_date'])
            : null;
        $activeTab = ($query['tab'] ?? 'catalog') === 'snapshots' ? 'snapshots' : 'catalog';

        $snapshotCategory = isset($query['snapshot_category']) && is_string($query['snapshot_category']) && $query['snapshot_category'] !== ''
            ? $query['snapshot_category']
            : null;
        $snapshotBatch = isset($query['batch_key']) && is_string($query['batch_key']) && $query['batch_key'] !== ''
            ? $query['batch_key']
            : null;
        $snapshotSearch = isset($query['snapshot_search']) && is_string($query['snapshot_search']) && trim($query['snapshot_search']) !== ''
            ? trim($query['snapshot_search'])
            : null;

        // 当該回次の関連データを一括取得（N+1防止）
        $timetables = $this->metricsRepository->getTimetablesForEdition($edition->id);
        $siteMaps = $this->metricsRepository->getSiteMapsForEdition($edition->id);
        $visitorMaps = $this->metricsRepository->getVisitorMapsForEdition($edition->id);
        $counts = $this->metricsRepository->getEditionCounts($edition);

        $scheduleCount = $counts['schedule_count'];
        $organizationCount = $counts['organization_count'];
        $activeStaffCount = $counts['active_staff_count'];
        $editionStaffCount = $counts['edition_staff_count'];
        $editionSectionCount = $counts['edition_section_count'];
        $equipmentRequirementCount = $counts['equipment_requirement_count'];
        $rentalLineCount = $counts['rental_line_count'];
        $gozaTotalCount = $counts['goza_total_count'];
        $gozaApprovedCount = $counts['goza_approved_count'];

        $latestMap = $this->snapshotRepository->getLatestByReportAndTargetForEdition($edition->id);
        $countMap = $this->snapshotRepository->countByReportAndTargetForEdition($edition->id);
        $snapshots = $this->snapshotRepository->getForEdition($edition->id, $snapshotCategory, $snapshotBatch, $snapshotSearch);
        $batches = $this->snapshotRepository->getDistinctBatchesForEdition($edition->id);
        $snapshotSummary = $this->snapshotRepository->getSummaryForEdition($edition->id);

        $editionQuery = ['festival_edition_id' => $edition->id];
        $dateQuery = $targetDate !== null ? ['date' => $targetDate] : [];
        $staffEditionId = $staffScope === 'edition' ? $edition->id : null;
        $staffDisplayCount = $staffScope === 'edition' ? $editionStaffCount : $activeStaffCount;

        $itemsByCategory = [];
        foreach (PdfReportCategory::cases() as $cat) {
            $itemsByCategory[$cat->value] = [];
        }

        $totalReportTypes = 0;
        $totalSelectableItems = 0;

        $addItem = function (PdfReportCatalogItemDTO $item) use (&$itemsByCategory, &$totalReportTypes, &$totalSelectableItems): void {
            $itemsByCategory[$item->key->category()->value][] = $item;
            $totalReportTypes++;
            if ($item->children !== []) {
                foreach ($item->children as $child) {
                    if ($child->isAvailable) {
                        $totalSelectableItems++;
                    }
                }
            } elseif ($item->isAvailable) {
                $totalSelectableItems++;
            }
        };

        $makeSnapshotMeta = static function (PdfReportKey $key, ?int $targetId = null) use ($latestMap, $countMap): array {
            $lookup = EditionPdfSnapshot::lookupKey($key->value, $key->targetType(), $targetId);

            return [
                'latest' => $latestMap->get($lookup),
                'count' => $countMap[$lookup] ?? 0,
            ];
        };

        // 1. 運営・組織・スタッフ
        if ($user->can('viewAny', Schedule::class)) {
            $meta = $makeSnapshotMeta(PdfReportKey::Schedules);
            $addItem(new PdfReportCatalogItemDTO(
                key: PdfReportKey::Schedules,
                targetType: null,
                targetId: null,
                title: PdfReportKey::Schedules->label(),
                subtitle: "{$edition->year}年 全期間",
                paperLabel: PdfReportKey::Schedules->paperLabel(),
                purpose: PdfReportKey::Schedules->purpose(),
                specSummary: PdfReportKey::Schedules->specSummary(),
                scope: PdfReportKey::Schedules->scope(),
                downloadUrl: route('schedules.pdf', ['year' => $edition->year, 'tab' => 'all']),
                previewUrl: null,
                recordCount: $scheduleCount,
                countLabel: "{$scheduleCount}件",
                isAvailable: true,
                unavailableReason: null,
                manageUrl: route('schedules.index'),
                latestSnapshot: $meta['latest'],
                snapshotCount: $meta['count'],
                supportsSensitive: false,
            ));
        }

        if ($user->can('viewAny', OrganizationUnit::class)) {
            $metaChart = $makeSnapshotMeta(PdfReportKey::OrganizationChart);
            $addItem(new PdfReportCatalogItemDTO(
                key: PdfReportKey::OrganizationChart,
                targetType: null,
                targetId: null,
                title: PdfReportKey::OrganizationChart->label(),
                subtitle: '共通マスター（最新状態）',
                paperLabel: PdfReportKey::OrganizationChart->paperLabel(),
                purpose: PdfReportKey::OrganizationChart->purpose(),
                specSummary: PdfReportKey::OrganizationChart->specSummary(),
                scope: PdfReportKey::OrganizationChart->scope(),
                downloadUrl: route('organizations.pdf'),
                previewUrl: null,
                recordCount: $organizationCount,
                countLabel: "{$organizationCount}組織",
                isAvailable: true,
                unavailableReason: null,
                manageUrl: route('organizations.index'),
                latestSnapshot: $metaChart['latest'],
                snapshotCount: $metaChart['count'],
                supportsSensitive: false,
            ));

            $metaOrgStaff = $makeSnapshotMeta(PdfReportKey::OrganizationStaffList);
            $addItem(new PdfReportCatalogItemDTO(
                key: PdfReportKey::OrganizationStaffList,
                targetType: null,
                targetId: null,
                title: PdfReportKey::OrganizationStaffList->label(),
                subtitle: '共通マスター（最新状態）',
                paperLabel: PdfReportKey::OrganizationStaffList->paperLabel(),
                purpose: PdfReportKey::OrganizationStaffList->purpose(),
                specSummary: PdfReportKey::OrganizationStaffList->specSummary(),
                scope: PdfReportKey::OrganizationStaffList->scope(),
                downloadUrl: route('organizations.staff-list-pdf'),
                previewUrl: null,
                recordCount: $organizationCount,
                countLabel: "{$organizationCount}組織",
                isAvailable: true,
                unavailableReason: null,
                manageUrl: route('organizations.index'),
                latestSnapshot: $metaOrgStaff['latest'],
                snapshotCount: $metaOrgStaff['count'],
                supportsSensitive: false,
            ));
        }

        if ($user->can('viewAny', Staff::class)) {
            $staffQuery = $staffEditionId !== null ? ['festival_edition_id' => $staffEditionId] : [];
            $staffSub = $staffScope === 'edition' ? '当該回次配置スタッフ' : '全稼働スタッフ';

            $metaStaffList = $makeSnapshotMeta(PdfReportKey::StaffList);
            $addItem(new PdfReportCatalogItemDTO(
                key: PdfReportKey::StaffList,
                targetType: null,
                targetId: null,
                title: PdfReportKey::StaffList->label(),
                subtitle: $staffSub,
                paperLabel: PdfReportKey::StaffList->paperLabel(),
                purpose: PdfReportKey::StaffList->purpose(),
                specSummary: PdfReportKey::StaffList->specSummary(),
                scope: PdfReportKey::StaffList->scope(),
                downloadUrl: route('staff.pdf', $staffQuery),
                previewUrl: null,
                recordCount: $staffDisplayCount,
                countLabel: "{$staffDisplayCount}名",
                isAvailable: true,
                unavailableReason: null,
                manageUrl: route('staff.index'),
                latestSnapshot: $metaStaffList['latest'],
                snapshotCount: $metaStaffList['count'],
                supportsSensitive: false,
            ));

            if ($user->can('viewToken', Staff::class)) {
                $metaStaffCards = $makeSnapshotMeta(PdfReportKey::StaffCards);
                $addItem(new PdfReportCatalogItemDTO(
                    key: PdfReportKey::StaffCards,
                    targetType: null,
                    targetId: null,
                    title: PdfReportKey::StaffCards->label(),
                    subtitle: $staffSub,
                    paperLabel: PdfReportKey::StaffCards->paperLabel(),
                    purpose: PdfReportKey::StaffCards->purpose(),
                    specSummary: PdfReportKey::StaffCards->specSummary(),
                    scope: PdfReportKey::StaffCards->scope(),
                    downloadUrl: route('staff.print-cards', $staffQuery),
                    previewUrl: route('staff.print-cards', array_merge($staffQuery, ['preview' => 1])),
                    recordCount: $staffDisplayCount,
                    countLabel: "{$staffDisplayCount}名",
                    isAvailable: true,
                    unavailableReason: null,
                    manageUrl: route('staff.index'),
                    latestSnapshot: $metaStaffCards['latest'],
                    snapshotCount: $metaStaffCards['count'],
                    supportsSensitive: false,
                ));
            }
        }

        // 2. 進行・人員配置
        if ($user->can('viewAny', Timetable::class)) {
            $timetableChildren = [];
            foreach ($timetables as $timetable) {
                $meta = $makeSnapshotMeta(PdfReportKey::TimetableMatrix, $timetable->id);
                $dateLabel = $timetable->target_date?->format('Y/m/d') ?? '日付未設定';
                $timetableChildren[] = new PdfReportCatalogItemDTO(
                    key: PdfReportKey::TimetableMatrix,
                    targetType: 'timetable',
                    targetId: $timetable->id,
                    title: $timetable->name,
                    subtitle: "運行日: {$dateLabel}",
                    paperLabel: PdfReportKey::TimetableMatrix->paperLabel(),
                    purpose: PdfReportKey::TimetableMatrix->purpose(),
                    specSummary: PdfReportKey::TimetableMatrix->specSummary(),
                    scope: PdfReportKey::TimetableMatrix->scope(),
                    downloadUrl: route('timetables.matrix-pdf', $timetable),
                    previewUrl: route('timetables.matrix-pdf', ['timetable' => $timetable->id, 'preview' => 1]),
                    recordCount: null,
                    countLabel: $dateLabel,
                    isAvailable: true,
                    unavailableReason: null,
                    manageUrl: route('timetable.index', ['timetable_id' => $timetable->id]),
                    latestSnapshot: $meta['latest'],
                    snapshotCount: $meta['count'],
                    supportsSensitive: false,
                    isChild: true,
                );
            }

            $addItem(new PdfReportCatalogItemDTO(
                key: PdfReportKey::TimetableMatrix,
                targetType: 'timetable',
                targetId: null,
                title: PdfReportKey::TimetableMatrix->label(),
                subtitle: $timetables->isEmpty() ? '運行日程未登録' : "{$timetables->count()}日程を展開中",
                paperLabel: PdfReportKey::TimetableMatrix->paperLabel(),
                purpose: PdfReportKey::TimetableMatrix->purpose(),
                specSummary: PdfReportKey::TimetableMatrix->specSummary(),
                scope: PdfReportKey::TimetableMatrix->scope(),
                downloadUrl: '',
                previewUrl: null,
                recordCount: $timetables->count(),
                countLabel: "{$timetables->count()}日程",
                isAvailable: $timetables->isNotEmpty(),
                unavailableReason: $timetables->isEmpty() ? 'この開催回次に運行日程が登録されていません' : null,
                manageUrl: route('timetables.index'),
                latestSnapshot: null,
                snapshotCount: 0,
                supportsSensitive: false,
                children: $timetableChildren,
            ));
        }

        if ($user->can('viewAny', EditionSection::class)) {
            $metaSections = $makeSnapshotMeta(PdfReportKey::Sections);
            $addItem(new PdfReportCatalogItemDTO(
                key: PdfReportKey::Sections,
                targetType: null,
                targetId: null,
                title: PdfReportKey::Sections->label(),
                subtitle: null,
                paperLabel: PdfReportKey::Sections->paperLabel(),
                purpose: PdfReportKey::Sections->purpose(),
                specSummary: PdfReportKey::Sections->specSummary(),
                scope: PdfReportKey::Sections->scope(),
                downloadUrl: route('assignments.sections-pdf', $editionQuery),
                previewUrl: null,
                recordCount: $editionSectionCount,
                countLabel: "{$editionSectionCount}班",
                isAvailable: true,
                unavailableReason: null,
                manageUrl: route('assignments.index', $editionQuery),
                latestSnapshot: $metaSections['latest'],
                snapshotCount: $metaSections['count'],
                supportsSensitive: false,
            ));

            $metaAssign = $makeSnapshotMeta(PdfReportKey::TimetableAssignments);
            $assignQuery = array_merge($editionQuery, $dateQuery);
            $addItem(new PdfReportCatalogItemDTO(
                key: PdfReportKey::TimetableAssignments,
                targetType: null,
                targetId: null,
                title: PdfReportKey::TimetableAssignments->label(),
                subtitle: $targetDate !== null ? "指定日: {$targetDate}" : '全日程 / 回次標準',
                paperLabel: PdfReportKey::TimetableAssignments->paperLabel(),
                purpose: PdfReportKey::TimetableAssignments->purpose(),
                specSummary: PdfReportKey::TimetableAssignments->specSummary(),
                scope: PdfReportKey::TimetableAssignments->scope(),
                downloadUrl: route('assignments.assignments-pdf', $assignQuery),
                previewUrl: route('assignments.assignments-pdf', array_merge($assignQuery, ['preview' => 1])),
                recordCount: $editionSectionCount,
                countLabel: "{$editionSectionCount}班",
                isAvailable: true,
                unavailableReason: null,
                manageUrl: route('assignments.index', $editionQuery),
                latestSnapshot: $metaAssign['latest'],
                snapshotCount: $metaAssign['count'],
                supportsSensitive: false,
            ));

            $metaRoll = $makeSnapshotMeta(PdfReportKey::SectionRollCall);
            $addItem(new PdfReportCatalogItemDTO(
                key: PdfReportKey::SectionRollCall,
                targetType: null,
                targetId: null,
                title: PdfReportKey::SectionRollCall->label(),
                subtitle: $targetDate !== null ? "指定日: {$targetDate}" : '全班一括（1班1ページ）',
                paperLabel: PdfReportKey::SectionRollCall->paperLabel(),
                purpose: PdfReportKey::SectionRollCall->purpose(),
                specSummary: PdfReportKey::SectionRollCall->specSummary(),
                scope: PdfReportKey::SectionRollCall->scope(),
                downloadUrl: route('assignments.roll-call-pdf', $assignQuery),
                previewUrl: null,
                recordCount: $editionSectionCount,
                countLabel: "{$editionSectionCount}班",
                isAvailable: true,
                unavailableReason: null,
                manageUrl: route('assignments.index', $editionQuery),
                latestSnapshot: $metaRoll['latest'],
                snapshotCount: $metaRoll['count'],
                supportsSensitive: false,
            ));
        }

        // 3. 資機材・レンタル
        if ($user->can('viewAny', Equipment::class)) {
            $metaEquip = $makeSnapshotMeta(PdfReportKey::EquipmentRequirements);
            $addItem(new PdfReportCatalogItemDTO(
                key: PdfReportKey::EquipmentRequirements,
                targetType: null,
                targetId: null,
                title: PdfReportKey::EquipmentRequirements->label(),
                subtitle: null,
                paperLabel: PdfReportKey::EquipmentRequirements->paperLabel(),
                purpose: PdfReportKey::EquipmentRequirements->purpose(),
                specSummary: PdfReportKey::EquipmentRequirements->specSummary(),
                scope: PdfReportKey::EquipmentRequirements->scope(),
                downloadUrl: route('equipments.requirements.pdf', $editionQuery),
                previewUrl: null,
                recordCount: $equipmentRequirementCount,
                countLabel: "{$equipmentRequirementCount}登録",
                isAvailable: true,
                unavailableReason: null,
                manageUrl: route('equipments.requirements.index', $editionQuery),
                latestSnapshot: $metaEquip['latest'],
                snapshotCount: $metaEquip['count'],
                supportsSensitive: false,
            ));
        }

        if ($user->can('viewAny', RentalOrder::class)) {
            $metaRental = $makeSnapshotMeta(PdfReportKey::RentalOrder);
            $addItem(new PdfReportCatalogItemDTO(
                key: PdfReportKey::RentalOrder,
                targetType: null,
                targetId: null,
                title: PdfReportKey::RentalOrder->label(),
                subtitle: null,
                paperLabel: PdfReportKey::RentalOrder->paperLabel(),
                purpose: PdfReportKey::RentalOrder->purpose(),
                specSummary: PdfReportKey::RentalOrder->specSummary(),
                scope: PdfReportKey::RentalOrder->scope(),
                downloadUrl: route('equipments.rentals.pdf', $editionQuery),
                previewUrl: null,
                recordCount: $rentalLineCount,
                countLabel: "{$rentalLineCount}明細",
                isAvailable: true,
                unavailableReason: null,
                manageUrl: route('equipments.rentals.index', $editionQuery),
                latestSnapshot: $metaRental['latest'],
                snapshotCount: $metaRental['count'],
                supportsSensitive: false,
            ));

            $metaRentalBreakdown = $makeSnapshotMeta(PdfReportKey::RentalOrderBreakdown);
            $addItem(new PdfReportCatalogItemDTO(
                key: PdfReportKey::RentalOrderBreakdown,
                targetType: null,
                targetId: null,
                title: PdfReportKey::RentalOrderBreakdown->label(),
                subtitle: null,
                paperLabel: PdfReportKey::RentalOrderBreakdown->paperLabel(),
                purpose: PdfReportKey::RentalOrderBreakdown->purpose(),
                specSummary: PdfReportKey::RentalOrderBreakdown->specSummary(),
                scope: PdfReportKey::RentalOrderBreakdown->scope(),
                downloadUrl: route('equipments.rentals.breakdown.pdf', $editionQuery),
                previewUrl: null,
                recordCount: $rentalLineCount,
                countLabel: "{$rentalLineCount}明細",
                isAvailable: true,
                unavailableReason: null,
                manageUrl: route('equipments.rentals.breakdown', $editionQuery),
                latestSnapshot: $metaRentalBreakdown['latest'],
                snapshotCount: $metaRentalBreakdown['count'],
                supportsSensitive: false,
            ));
        }

        // 4. ござ市運営・届出
        if ($user->can('viewAny', GozaApplication::class)) {
            $gozaConfigs = [
                [PdfReportKey::GozaApplications, 'goza.applications.pdf', 'goza.applications.index', $gozaTotalCount, "全{$gozaTotalCount}件"],
                [PdfReportKey::GozaRoster, 'goza.roster.pdf', 'goza.roster.index', $gozaApprovedCount, "決定{$gozaApprovedCount}件"],
                [PdfReportKey::GozaPermits, 'goza.reports.permits-pdf', 'goza.checkin.index', $gozaApprovedCount, "決定{$gozaApprovedCount}件"],
                [PdfReportKey::GozaHealthCenter, 'goza.reports.health-center-pdf', 'goza.checkin.index', $gozaApprovedCount, "決定{$gozaApprovedCount}件対象"],
                [PdfReportKey::GozaReceptionLedger, 'goza.reports.reception-ledger-pdf', 'goza.checkin.index', $gozaApprovedCount, "決定{$gozaApprovedCount}件"],
                [PdfReportKey::GozaEquipmentHandover, 'goza.reports.equipment-handover-pdf', 'goza.checkin.index', $gozaApprovedCount, "決定{$gozaApprovedCount}件対象"],
                [PdfReportKey::GozaSetupPatrol, 'goza.reports.setup-patrol-pdf', 'goza.checkin.index', $gozaApprovedCount, "決定{$gozaApprovedCount}件"],
                [PdfReportKey::GozaExtraBagSales, 'goza.reports.extra-bag-sales-pdf', 'goza.checkin.index', null, '随時記入用'],
            ];

            foreach ($gozaConfigs as [$reportKey, $dlRoute, $manageRoute, $count, $label]) {
                $meta = $makeSnapshotMeta($reportKey);
                $addItem(new PdfReportCatalogItemDTO(
                    key: $reportKey,
                    targetType: null,
                    targetId: null,
                    title: $reportKey->label(),
                    subtitle: null,
                    paperLabel: $reportKey->paperLabel(),
                    purpose: $reportKey->purpose(),
                    specSummary: $reportKey->specSummary(),
                    scope: $reportKey->scope(),
                    downloadUrl: route($dlRoute, $editionQuery),
                    previewUrl: null,
                    recordCount: $count,
                    countLabel: $label,
                    isAvailable: true,
                    unavailableReason: null,
                    manageUrl: route($manageRoute, $editionQuery),
                    latestSnapshot: $meta['latest'],
                    snapshotCount: $meta['count'],
                    supportsSensitive: $reportKey->supportsSensitiveFlag(),
                ));
            }
        }

        // 5. 図面・マップ
        if ($user->can('viewAny', SiteMap::class)) {
            $siteMapChildren = [];
            foreach ($siteMaps as $siteMap) {
                $meta = $makeSnapshotMeta(PdfReportKey::SiteMap, $siteMap->id);
                $typeEnum = $siteMap->mapTypeEnum();
                $siteMapChildren[] = new PdfReportCatalogItemDTO(
                    key: PdfReportKey::SiteMap,
                    targetType: 'site_map',
                    targetId: $siteMap->id,
                    title: $siteMap->title,
                    subtitle: $typeEnum->icon().' '.$typeEnum->label(),
                    paperLabel: PdfReportKey::SiteMap->paperLabel(),
                    purpose: $typeEnum->description(),
                    specSummary: PdfReportKey::SiteMap->specSummary(),
                    scope: PdfReportKey::SiteMap->scope(),
                    downloadUrl: route('site-maps.pdf', $siteMap),
                    previewUrl: null,
                    recordCount: null,
                    countLabel: $typeEnum->shortLabel(),
                    isAvailable: true,
                    unavailableReason: null,
                    manageUrl: route('site-maps.editor', $siteMap),
                    latestSnapshot: $meta['latest'],
                    snapshotCount: $meta['count'],
                    supportsSensitive: false,
                    isChild: true,
                );
            }

            $addItem(new PdfReportCatalogItemDTO(
                key: PdfReportKey::SiteMap,
                targetType: 'site_map',
                targetId: null,
                title: PdfReportKey::SiteMap->label(),
                subtitle: $siteMaps->isEmpty() ? '図面未登録' : "{$siteMaps->count()}図面を展開中",
                paperLabel: PdfReportKey::SiteMap->paperLabel(),
                purpose: PdfReportKey::SiteMap->purpose(),
                specSummary: PdfReportKey::SiteMap->specSummary(),
                scope: PdfReportKey::SiteMap->scope(),
                downloadUrl: '',
                previewUrl: null,
                recordCount: $siteMaps->count(),
                countLabel: "{$siteMaps->count()}図面",
                isAvailable: $siteMaps->isNotEmpty(),
                unavailableReason: $siteMaps->isEmpty() ? 'この開催回次に白地図図面が登録されていません' : null,
                manageUrl: route('site-maps.index', $editionQuery),
                latestSnapshot: null,
                snapshotCount: 0,
                supportsSensitive: false,
                children: $siteMapChildren,
            ));
        }

        if ($user->can('viewAny', VisitorMap::class)) {
            $visitorMapChildren = [];
            foreach ($visitorMaps as $visitorMap) {
                $meta = $makeSnapshotMeta(PdfReportKey::VisitorMap, $visitorMap->id);
                $paperText = $visitorMap->paper_size->value.'横';
                $layoutText = $visitorMap->layout_template->label();
                $visitorMapChildren[] = new PdfReportCatalogItemDTO(
                    key: PdfReportKey::VisitorMap,
                    targetType: 'visitor_map',
                    targetId: $visitorMap->id,
                    title: $visitorMap->title,
                    subtitle: "{$paperText} / {$layoutText}",
                    paperLabel: $paperText,
                    purpose: PdfReportKey::VisitorMap->purpose(),
                    specSummary: PdfReportKey::VisitorMap->specSummary(),
                    scope: PdfReportKey::VisitorMap->scope(),
                    downloadUrl: route('visitor-maps.pdf', $visitorMap),
                    previewUrl: route('visitor-maps.preview', $visitorMap),
                    recordCount: null,
                    countLabel: $paperText,
                    isAvailable: true,
                    unavailableReason: null,
                    manageUrl: route('visitor-maps.editor', $visitorMap),
                    latestSnapshot: $meta['latest'],
                    snapshotCount: $meta['count'],
                    supportsSensitive: false,
                    isChild: true,
                );
            }

            $addItem(new PdfReportCatalogItemDTO(
                key: PdfReportKey::VisitorMap,
                targetType: 'visitor_map',
                targetId: null,
                title: PdfReportKey::VisitorMap->label(),
                subtitle: $visitorMaps->isEmpty() ? 'マップ未登録' : "{$visitorMaps->count()}マップを展開中",
                paperLabel: PdfReportKey::VisitorMap->paperLabel(),
                purpose: PdfReportKey::VisitorMap->purpose(),
                specSummary: PdfReportKey::VisitorMap->specSummary(),
                scope: PdfReportKey::VisitorMap->scope(),
                downloadUrl: '',
                previewUrl: null,
                recordCount: $visitorMaps->count(),
                countLabel: "{$visitorMaps->count()}マップ",
                isAvailable: $visitorMaps->isNotEmpty(),
                unavailableReason: $visitorMaps->isEmpty() ? 'この開催回次に来場者マップが登録されていません' : null,
                manageUrl: route('visitor-maps.index', $editionQuery),
                latestSnapshot: null,
                snapshotCount: 0,
                supportsSensitive: false,
                children: $visitorMapChildren,
            ));
        }

        $groups = [];
        foreach (PdfReportCategory::cases() as $category) {
            $items = $itemsByCategory[$category->value];
            if ($items === []) {
                continue;
            }
            $groups[] = new PdfReportGroupDTO($category, $items);
        }

        return new PdfReportCenterDataDTO(
            edition: $edition,
            groups: $groups,
            snapshots: $snapshots,
            batches: $batches,
            totalReportTypes: $totalReportTypes,
            totalSelectableItems: $totalSelectableItems,
            snapshotSummary: $snapshotSummary,
            timetables: $timetables,
            staffScope: $staffScope,
            targetDate: $targetDate,
            activeTab: $activeTab,
            canCreateSnapshot: $user->can('create', EditionPdfSnapshot::class),
            canViewSensitive: $user->can('viewSensitive', GozaApplication::class),
            canLockSnapshot: $user->can('lock', new EditionPdfSnapshot),
            canDeleteSnapshot: $user->can('delete', new EditionPdfSnapshot(['is_locked' => false])),
        );
    }
}
