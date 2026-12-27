<?php

namespace App\Services;

use App\DTOs\GlobalSearchResultDTO;
use App\DTOs\WorkspaceContextDTO;
use App\Models\BoothFacilityMaster;
use App\Models\Equipment;
use App\Models\GozaApplication;
use App\Models\Schedule;
use App\Models\SiteMap;
use App\Models\Staff;
use App\Models\Task;
use App\Models\User;
use App\Models\Vendor;
use App\Repositories\Contracts\BoothFacilityMasterRepositoryInterface;
use App\Repositories\Contracts\EquipmentRepositoryInterface;
use App\Repositories\Contracts\GozaApplicationRepositoryInterface;
use App\Repositories\Contracts\ScheduleRepositoryInterface;
use App\Repositories\Contracts\StaffRepositoryInterface;
use App\Repositories\Contracts\TaskRepositoryInterface;
use App\Repositories\Contracts\VendorRepositoryInterface;
use App\Services\GlobalSearch\CommandPaletteScreenCatalog;

class GlobalSearchService
{
    public function __construct(
        protected StaffRepositoryInterface $staffRepository,
        protected VendorRepositoryInterface $vendorRepository,
        protected EquipmentRepositoryInterface $equipmentRepository,
        protected ScheduleRepositoryInterface $scheduleRepository,
        protected TaskRepositoryInterface $taskRepository,
        protected GozaApplicationRepositoryInterface $gozaApplicationRepository,
        protected BoothFacilityMasterRepositoryInterface $boothFacilityMasterRepository,
        protected WorkspaceContextService $workspaceContextService,
        protected CommandPaletteScreenCatalog $screenCatalog,
    ) {}

    /**
     * システム横断クイック検索＆コマンドパレット実行
     *
     * @return array{
     *     query: string,
     *     total: int,
     *     groups: array<int, array{
     *         key: string,
     *         label: string,
     *         icon: string,
     *         items: array<int, array{
     *             category: string,
     *             category_label: string,
     *             icon: string,
     *             title: string,
     *             subtitle: string,
     *             url: string,
     *             badge: ?string
     *         }>
     *     }>
     * }
     */
    public function search(
        string $rawQuery,
        User $user,
        int $limitPerCategory = 5,
        ?WorkspaceContextDTO $context = null,
    ): array {
        $keyword = trim($rawQuery);
        $context ??= $this->workspaceContextService->resolve();

        if ($keyword === '') {
            $quickScreens = $this->screenCatalog->getRecommendedScreens($user, $context, 6);

            return [
                'query' => '',
                'total' => count($quickScreens),
                'groups' => $quickScreens !== [] ? [[
                    'key' => 'screens',
                    'label' => $context->isOperationsMode() ? '当日おすすめ画面' : 'よく使う画面へジャンプ',
                    'icon' => '⚡',
                    'items' => $quickScreens,
                ]] : [],
            ];
        }

        $groups = [];
        $total = 0;

        // 1. 画面クイックジャンプ
        $screenItems = $this->screenCatalog->searchScreens($keyword, $user, $context, $limitPerCategory);
        if ($screenItems !== []) {
            $total += count($screenItems);
            $groups[] = [
                'key' => 'screens',
                'label' => '画面・機能ショートカット',
                'icon' => '🧭',
                'items' => $screenItems,
            ];
        }

        // 2. ござ市 申込台帳
        if ($user->can('viewAny', GozaApplication::class)) {
            $editionId = $context->edition?->id;
            $selectedTimetable = $context->timetable;
            $isOps = $context->isOperationsMode() && $selectedTimetable !== null;

            $appItems = $this->gozaApplicationRepository->searchQuick($keyword, $editionId, $limitPerCategory)
                ->map(function (GozaApplication $app) use ($isOps): array {
                    $vendorName = $app->vendor?->name ?? '（未紐づけ）';
                    $subtitle = implode('・', array_filter([
                        $app->application_code,
                        $app->items_summary,
                        $app->festivalEdition?->name,
                    ]));
                    $url = $isOps
                        ? route('goza.checkin.index', ['festival_edition_id' => $app->festival_edition_id, 'search' => $app->application_code])
                        : route('goza.applications.index', ['festival_edition_id' => $app->festival_edition_id, 'search' => $app->application_code]);

                    return (new GlobalSearchResultDTO(
                        category: 'goza_applications',
                        categoryLabel: 'ござ市申込',
                        icon: '📝',
                        title: $vendorName,
                        subtitle: $subtitle !== '' ? $subtitle : 'ござ市申込台帳',
                        url: $url,
                        badge: $isOps ? '当日受付へ' : $app->status_enum->label(),
                    ))->toArray();
                })
                ->values()
                ->all();

            if ($appItems !== []) {
                $total += count($appItems);
                $groups[] = [
                    'key' => 'goza_applications',
                    'label' => 'ござ市 申込',
                    'icon' => '📝',
                    'items' => $appItems,
                ];
            }
        }

        // 3. ブース・設備マスター
        if ($context->edition !== null && $user->can('viewAny', BoothFacilityMaster::class)) {
            $targetEditionId = $context->edition->id;
            $masterItems = $this->boothFacilityMasterRepository->searchQuick($keyword, $targetEditionId, $limitPerCategory)
                ->map(function (BoothFacilityMaster $item) use ($targetEditionId): array {
                    $subtitle = implode('・', array_filter([
                        $item->area?->name,
                        $item->presenter()->categoryLabel(),
                        $item->presenter()->participationDayLabel(),
                        $item->location_description,
                    ]));

                    $displayName = $item->presenter()->displayName();

                    return (new GlobalSearchResultDTO(
                        category: 'booth_facility_masters',
                        categoryLabel: 'ブース・設備マスター',
                        icon: '🗂️',
                        title: $displayName,
                        subtitle: $subtitle !== '' ? $subtitle : 'ブース・設備マスター一覧',
                        url: route('booth-facility-masters.index', ['festival_edition_id' => $targetEditionId, 'search' => $displayName]),
                        badge: $item->presenter()->categoryLabel(),
                    ))->toArray();
                })
                ->values()
                ->all();

            if ($masterItems !== []) {
                $total += count($masterItems);
                $groups[] = [
                    'key' => 'booth_facility_masters',
                    'label' => 'ブース・設備マスター',
                    'icon' => '🗂️',
                    'items' => $masterItems,
                ];
            }
        }

        // 4. スタッフ
        if ($user->can('viewAny', Staff::class)) {
            $staffItems = $this->staffRepository->searchQuick($keyword, $limitPerCategory)
                ->map(function (Staff $staff): array {
                    $subtitle = implode('・', array_filter([$staff->kana, $staff->affiliation]));

                    return (new GlobalSearchResultDTO(
                        category: 'staff',
                        categoryLabel: 'スタッフ',
                        icon: '👷',
                        title: $staff->name,
                        subtitle: $subtitle !== '' ? $subtitle : 'スタッフ台帳',
                        url: route('staff.index', ['search' => $staff->name, 'detail' => $staff->id]),
                        badge: $staff->is_active ? '稼働可能' : '停止中',
                    ))->toArray();
                })
                ->values()
                ->all();

            if ($staffItems !== []) {
                $total += count($staffItems);
                $groups[] = [
                    'key' => 'staff',
                    'label' => 'スタッフ',
                    'icon' => '👷',
                    'items' => $staffItems,
                ];
            }
        }

        // 5. 出展・出店者
        if ($user->can('viewAny', Vendor::class)) {
            $canViewSensitiveVendor = $user->can('viewSensitive', Vendor::class);
            $vendorItems = $this->vendorRepository->searchQuick($keyword, $limitPerCategory, $canViewSensitiveVendor)
                ->map(function (Vendor $vendor) use ($canViewSensitiveVendor): array {
                    $subtitle = $canViewSensitiveVendor
                        ? implode('・', array_filter([$vendor->contact_person, $vendor->contact]))
                        : '';

                    return (new GlobalSearchResultDTO(
                        category: 'vendors',
                        categoryLabel: '出展・出店者',
                        icon: '🎪',
                        title: $vendor->name,
                        subtitle: $subtitle !== '' ? $subtitle : '出展・出店者マスター',
                        url: route('vendors.index', ['search' => $vendor->name]),
                        badge: '出展・出店者',
                    ))->toArray();
                })
                ->values()
                ->all();

            if ($vendorItems !== []) {
                $total += count($vendorItems);
                $groups[] = [
                    'key' => 'vendors',
                    'label' => '出展・出店者',
                    'icon' => '🎪',
                    'items' => $vendorItems,
                ];
            }
        }

        // 6. 機材・備品
        if ($user->can('viewAny', Equipment::class)) {
            $equipmentItems = $this->equipmentRepository->searchQuick($keyword, $limitPerCategory)
                ->map(function (Equipment $equipment): array {
                    $subtitle = implode('・', array_filter([
                        $equipment->type_enum->shortLabel(),
                        $equipment->specification,
                        $equipment->presenter()->storageLocationName(),
                    ]));

                    return (new GlobalSearchResultDTO(
                        category: 'equipments',
                        categoryLabel: '機材・備品',
                        icon: '📦',
                        title: $equipment->name,
                        subtitle: $subtitle !== '' ? $subtitle : '機材・備品台帳',
                        url: route('equipments.index', ['keyword' => $equipment->name]),
                        badge: $equipment->presenter()->formattedRentalUnitPrice() ?? "単位: {$equipment->unit}",
                    ))->toArray();
                })
                ->values()
                ->all();

            if ($equipmentItems !== []) {
                $total += count($equipmentItems);
                $groups[] = [
                    'key' => 'equipments',
                    'label' => '機材・備品',
                    'icon' => '📦',
                    'items' => $equipmentItems,
                ];
            }
        }

        // 7. スケジュール
        if ($user->can('viewAny', Schedule::class)) {
            $scheduleItems = $this->scheduleRepository->searchQuick($keyword, $limitPerCategory)
                ->map(function (Schedule $schedule): array {
                    $subtitle = implode('・', array_filter([
                        $schedule->start_date?->format('Y/m/d'),
                        $schedule->location,
                    ]));

                    return (new GlobalSearchResultDTO(
                        category: 'schedules',
                        categoryLabel: 'スケジュール',
                        icon: '📅',
                        title: $schedule->title,
                        subtitle: $subtitle !== '' ? $subtitle : '年間スケジュール',
                        url: route('schedules.index', [
                            'tab' => 'all',
                            'search' => $schedule->title,
                            'detail' => $schedule->id,
                        ]),
                        badge: $schedule->presenter()->statusLabel(),
                    ))->toArray();
                })
                ->values()
                ->all();

            if ($scheduleItems !== []) {
                $total += count($scheduleItems);
                $groups[] = [
                    'key' => 'schedules',
                    'label' => 'スケジュール',
                    'icon' => '📅',
                    'items' => $scheduleItems,
                ];
            }
        }

        // 7b. 白地図図面タイトル検索
        if ($user->can('viewAny', SiteMap::class)) {
            $siteMapItems = SiteMap::query()
                ->with('festivalEdition')
                ->where('title', 'like', '%'.$keyword.'%')
                ->orderByDesc('id')
                ->limit($limitPerCategory)
                ->get()
                ->map(static function (SiteMap $siteMap): array {
                    $typeEnum = $siteMap->mapTypeEnum();

                    return (new GlobalSearchResultDTO(
                        category: 'site_maps',
                        categoryLabel: '白地図',
                        icon: $typeEnum->icon(),
                        title: $siteMap->title,
                        subtitle: ($siteMap->festivalEdition?->name ?? '年次未設定').'・'.$typeEnum->label(),
                        url: route('site-maps.editor', $siteMap),
                        badge: $typeEnum->shortLabel(),
                    ))->toArray();
                })
                ->values()
                ->all();

            if ($siteMapItems !== []) {
                $total += count($siteMapItems);
                $groups[] = [
                    'key' => 'site_maps',
                    'label' => '白地図・会場図面',
                    'icon' => '🗺️',
                    'items' => $siteMapItems,
                ];
            }
        }

        // 8. 作業タスク
        if ($user->can('viewAny', Task::class)) {
            $taskItems = $this->taskRepository->searchQuick($keyword, $limitPerCategory)
                ->map(function (Task $task): array {
                    $subtitle = implode('・', array_filter([
                        $task->presenter()->dateTimeRange(),
                        $task->presenter()->groupNameLabel(),
                        $task->presenter()->sectionNameLabel(),
                    ]));
                    $url = route('tasks.index', array_filter([
                        'date' => $task->start_at?->toDateString(),
                        'section' => $task->taskGroup?->section_id !== null ? (string) $task->taskGroup->section_id : 'unassigned',
                    ]))."#task-{$task->id}";

                    return (new GlobalSearchResultDTO(
                        category: 'tasks',
                        categoryLabel: '作業タスク',
                        icon: '📋',
                        title: $task->title,
                        subtitle: $subtitle !== '' ? $subtitle : '作業タスク',
                        url: $url,
                        badge: $task->is_critical ? '最優先' : $task->presenter()->taskTypeShortLabel(),
                    ))->toArray();
                })
                ->values()
                ->all();

            if ($taskItems !== []) {
                $total += count($taskItems);
                $groups[] = [
                    'key' => 'tasks',
                    'label' => '作業タスク',
                    'icon' => '📋',
                    'items' => $taskItems,
                ];
            }
        }

        return [
            'query' => $keyword,
            'total' => $total,
            'groups' => $groups,
        ];
    }
}
