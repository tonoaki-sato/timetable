<?php

namespace App\Services;

use App\DTOs\GlobalSearchResultDTO;
use App\DTOs\WorkspaceContextDTO;
use App\Enums\WorkspaceMode;
use App\Models\Equipment;
use App\Models\EquipmentLogisticsPattern;
use App\Models\FestivalEdition;
use App\Models\GozaApplication;
use App\Models\GozaDayCheckin;
use App\Models\GozaExtinguisherAllocation;
use App\Models\GozaFeeMaster;
use App\Models\GozaIncident;
use App\Models\Lane;
use App\Models\LayoutArea;
use App\Models\Location;
use App\Models\LocationType;
use App\Models\OrganizationUnit;
use App\Models\Schedule;
use App\Models\SiteBaseMap;
use App\Models\Staff;
use App\Models\Timetable;
use App\Models\TimetableTask;
use App\Models\User;
use App\Models\Vendor;
use App\Repositories\Contracts\EquipmentRepositoryInterface;
use App\Repositories\Contracts\GozaApplicationRepositoryInterface;
use App\Repositories\Contracts\LayoutMapRepositoryInterface;
use App\Repositories\Contracts\ScheduleRepositoryInterface;
use App\Repositories\Contracts\StaffRepositoryInterface;
use App\Repositories\Contracts\TimetableTaskRepositoryInterface;
use App\Repositories\Contracts\VendorRepositoryInterface;

class GlobalSearchService
{
    public function __construct(
        protected StaffRepositoryInterface $staffRepository,
        protected VendorRepositoryInterface $vendorRepository,
        protected EquipmentRepositoryInterface $equipmentRepository,
        protected ScheduleRepositoryInterface $scheduleRepository,
        protected TimetableTaskRepositoryInterface $timetableTaskRepository,
        protected ?GozaApplicationRepositoryInterface $gozaApplicationRepository = null,
        protected ?LayoutMapRepositoryInterface $layoutMapRepository = null,
    ) {
        $this->gozaApplicationRepository ??= app(GozaApplicationRepositoryInterface::class);
        $this->layoutMapRepository ??= app(LayoutMapRepositoryInterface::class);
    }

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
        $context ??= app(WorkspaceContextService::class)->resolve();

        if ($keyword === '') {
            $quickScreens = $this->getRecommendedScreens($user, $context, 6);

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
        $screenItems = $this->searchScreens($keyword, $user, $context, $limitPerCategory);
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
                ->map(function (GozaApplication $app) use ($isOps, $selectedTimetable): array {
                    $vendorName = $app->vendor?->name ?? '（未紐づけ）';
                    $subtitle = implode('・', array_filter([
                        $app->application_code,
                        $app->items_summary,
                        $app->festivalEdition?->name,
                    ]));
                    $url = $isOps
                        ? route('timetables.goza.checkin.index', [$selectedTimetable, 'search' => $app->application_code])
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

        // 3. 会場配置コマ・設備
        if ($context->timetable !== null && $user->can('view', $context->timetable)) {
            $targetTimetableId = $context->timetable->id;
            $layoutItems = $this->layoutMapRepository->searchQuick($keyword, $targetTimetableId, $limitPerCategory)
                ->map(function ($item) use ($targetTimetableId): array {
                    $subtitle = implode('・', array_filter([
                        $item->area?->name,
                        $item->presenter()->typeLabel(),
                        $item->location_description,
                    ]));

                    return (new GlobalSearchResultDTO(
                        category: 'layout_items',
                        categoryLabel: '会場配置',
                        icon: '🗺️',
                        title: "[{$item->code}] ".$item->presenter()->displayName(),
                        subtitle: $subtitle !== '' ? $subtitle : '会場配置一覧',
                        url: route('timetables.layouts.booths', [$targetTimetableId, 'search' => $item->code]),
                        badge: $item->code,
                    ))->toArray();
                })
                ->values()
                ->all();

            if ($layoutItems !== []) {
                $total += count($layoutItems);
                $groups[] = [
                    'key' => 'layout_items',
                    'label' => '会場配置コマ・設備',
                    'icon' => '🗺️',
                    'items' => $layoutItems,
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
                        url: route('staff.show', $staff),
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
            $vendorItems = $this->vendorRepository->searchQuick($keyword, $limitPerCategory)
                ->map(function (Vendor $vendor): array {
                    $subtitle = implode('・', array_filter([$vendor->contact_person, $vendor->contact]));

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
                        badge: $equipment->presenter()->formattedQuantity() ?? "単位: {$equipment->unit}",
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
                        url: route('schedules.show', $schedule),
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

        // 8. 作業タスク
        if ($user->can('viewAny', TimetableTask::class)) {
            $taskItems = $this->timetableTaskRepository->searchQuick($keyword, $limitPerCategory)
                ->map(function (TimetableTask $task): array {
                    $timeRange = ($task->start_time && $task->end_time)
                        ? substr((string) $task->start_time, 0, 5).'〜'.substr((string) $task->end_time, 0, 5)
                        : null;
                    $subtitle = implode('・', array_filter([
                        $task->timetable?->name,
                        $task->timetableLane?->name,
                        $timeRange,
                    ]));
                    $url = $task->timetable_id
                        ? route('timetables.assignments', [$task->timetable_id, 'task_id' => $task->id])
                        : route('timetable-tasks.index');

                    return (new GlobalSearchResultDTO(
                        category: 'tasks',
                        categoryLabel: '作業タスク',
                        icon: '📋',
                        title: $task->title,
                        subtitle: $subtitle !== '' ? $subtitle : '作業タスク',
                        url: $url,
                        badge: $task->status ? $task->presenter()->statusLabel() : null,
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

    /**
     * コンテキストと権限に応じた画面ショートカット定義を構築
     *
     * @return array<int, array{
     *     key: string,
     *     icon: string,
     *     title: string,
     *     subtitle: string,
     *     url: string,
     *     badge: string,
     *     keywords: string,
     *     ops_priority: int,
     *     plan_priority: int
     * }>
     */
    protected function buildScreenCatalog(User $user, WorkspaceContextDTO $context): array
    {
        $tt = $context->timetable;
        $ed = $context->edition;
        $edQuery = $ed ? ['festival_edition_id' => $ed->id] : [];

        $catalog = [
            [
                'key' => 'dashboard',
                'icon' => '📊',
                'title' => '本部ダッシュボード',
                'subtitle' => '準備チェックリスト・当日司令塔コックピット',
                'url' => route('dashboard'),
                'badge' => 'ホーム',
                'keywords' => 'ダッシュボード ホーム 司令塔 コックピット トップ',
                'allowed' => true,
                'ops_priority' => 1,
                'plan_priority' => 1,
            ],
            [
                'key' => 'calendar',
                'icon' => '📅',
                'title' => '総合カレンダー',
                'subtitle' => '月間予定・会議・許認可の俯瞰',
                'url' => route('calendar.index'),
                'badge' => 'ホーム',
                'keywords' => 'カレンダー 年間 会議 予定 月間',
                'allowed' => $user->can('viewAny', Schedule::class),
                'ops_priority' => 50,
                'plan_priority' => 6,
            ],
            [
                'key' => 'schedules',
                'icon' => '📋',
                'title' => 'スケジュール管理',
                'subtitle' => '会議・申請・LINE告知文・iCal出力',
                'url' => route('schedules.index'),
                'badge' => 'ホーム',
                'keywords' => 'スケジュール 会議 許認可 line 告知 ics',
                'allowed' => $user->can('viewAny', Schedule::class),
                'ops_priority' => 60,
                'plan_priority' => 7,
            ],
            [
                'key' => 'timetables',
                'icon' => '📆',
                'title' => '運行日程管理',
                'subtitle' => '運行日一覧・新規登録・複製',
                'url' => route('timetables.index'),
                'badge' => '運行',
                'keywords' => '運行日程 タイムテーブル 一覧 複製 規制',
                'allowed' => $user->can('viewAny', Timetable::class),
                'ops_priority' => 40,
                'plan_priority' => 8,
            ],
        ];

        if ($tt !== null) {
            $catalog = array_merge($catalog, [
                [
                    'key' => 'matrix',
                    'icon' => '⏱️',
                    'title' => '当日進行表マトリクス',
                    'subtitle' => "{$tt->name} 時間軸×班軸グリッド・進行表PDF",
                    'url' => route('timetable.index', ['timetable_id' => $tt->id]),
                    'badge' => '運行',
                    'keywords' => '進行表 タイムテーブル マトリクス 当日 pdf',
                    'allowed' => $user->can('viewAny', Timetable::class),
                    'ops_priority' => 2,
                    'plan_priority' => 9,
                ],
                [
                    'key' => 'staff_timeline',
                    'icon' => '👥',
                    'title' => 'スタッフタイムライン',
                    'subtitle' => "{$tt->name} スタッフ稼働・空き枠・動態調整",
                    'url' => route('timetables.staff-timeline', $tt),
                    'badge' => '運行',
                    'keywords' => 'スタッフタイムライン ガント 稼働 空き枠 応援',
                    'allowed' => $user->can('view', $tt),
                    'ops_priority' => 5,
                    'plan_priority' => 20,
                ],
                [
                    'key' => 'lane_timeline',
                    'icon' => '📊',
                    'title' => '班別タイムライン',
                    'subtitle' => "{$tt->name} 班別ガントチャート",
                    'url' => route('timetables.lane-timeline', $tt),
                    'badge' => '運行',
                    'keywords' => '班別タイムライン ガント 班 レーン',
                    'allowed' => $user->can('view', $tt),
                    'ops_priority' => 12,
                    'plan_priority' => 21,
                ],
                [
                    'key' => 'assignments',
                    'icon' => '🧑‍🤝‍🧑',
                    'title' => '人員事前配置',
                    'subtitle' => "{$tt->name} タスク別スタッフアサイン",
                    'url' => route('timetables.assignments', $tt),
                    'badge' => '運行',
                    'keywords' => '人員配置 アサイン 割り当て シフト 事前配置',
                    'allowed' => $user->can('view', $tt),
                    'ops_priority' => 15,
                    'plan_priority' => 2,
                ],
                [
                    'key' => 'tasks',
                    'icon' => '📝',
                    'title' => 'タスク計画',
                    'subtitle' => "{$tt->name} 作業タスク登録・編集",
                    'url' => route('timetables.tasks.index', $tt),
                    'badge' => '運行',
                    'keywords' => 'タスク 作業 計画 共通タスク',
                    'allowed' => $user->can('viewAny', TimetableTask::class),
                    'ops_priority' => 25,
                    'plan_priority' => 10,
                ],
                [
                    'key' => 'lanes',
                    'icon' => '🏷️',
                    'title' => '担当班編成',
                    'subtitle' => "{$tt->name} 班長指名・固定メンバー",
                    'url' => route('timetables.lanes.index', $tt),
                    'badge' => '運行',
                    'keywords' => '担当班 班編成 班長 レーン',
                    'allowed' => $user->can('view', $tt),
                    'ops_priority' => 30,
                    'plan_priority' => 11,
                ],
                [
                    'key' => 'logistics',
                    'icon' => '🚚',
                    'title' => '搬出入計画',
                    'subtitle' => "{$tt->name} 資材物流ステップ管理",
                    'url' => route('timetables.logistics.index', $tt),
                    'badge' => '運行',
                    'keywords' => '搬出入 物流 資材 配送',
                    'allowed' => $user->can('view', $tt),
                    'ops_priority' => 35,
                    'plan_priority' => 12,
                ],
                [
                    'key' => 'layouts_booths',
                    'icon' => '🗺️',
                    'title' => '会場配置一覧・サマリー',
                    'subtitle' => "{$tt->name} ござ市コマ割り・設備配置",
                    'url' => route('timetables.layouts.booths', $tt),
                    'badge' => '会場',
                    'keywords' => '配置 コマ割り ブース 設備 レイアウト',
                    'allowed' => $user->can('view', $tt),
                    'ops_priority' => 18,
                    'plan_priority' => 4,
                ],
                [
                    'key' => 'site_maps',
                    'icon' => '🎨',
                    'title' => '白地図エディタ (A3 1/400)',
                    'subtitle' => "{$tt->name} ベクター図面ブース配置・PDF出力",
                    'url' => route('timetables.site-maps.editor', $tt),
                    'badge' => '会場',
                    'keywords' => '白地図 図面 cad svg pdf 衛生圏 20m',
                    'allowed' => $user->can('viewAny', SiteBaseMap::class),
                    'ops_priority' => 22,
                    'plan_priority' => 5,
                ],
                [
                    'key' => 'cone_maps',
                    'icon' => '🔺',
                    'title' => 'カラーコーン配置エディタ',
                    'subtitle' => "{$tt->name} コーン・バリケード図面",
                    'url' => route('timetables.cone-maps.editor', $tt),
                    'badge' => '会場',
                    'keywords' => 'カラーコーン バリケード コーンバー 規制 図面',
                    'allowed' => $user->can('viewAny', SiteBaseMap::class),
                    'ops_priority' => 24,
                    'plan_priority' => 14,
                ],
                [
                    'key' => 'goza_extinguishers',
                    'icon' => '🧯',
                    'title' => '区画配置＆消火器算定',
                    'subtitle' => "{$tt->name} 消火器4ルール算定・相性NG・衛生例外",
                    'url' => route('timetables.goza.extinguishers.index', $tt),
                    'badge' => 'ござ市',
                    'keywords' => '消火器 相性ng 消防署 保健所 三方幕 算定',
                    'allowed' => $user->can('viewAny', GozaExtinguisherAllocation::class),
                    'ops_priority' => 14,
                    'plan_priority' => 13,
                ],
                [
                    'key' => 'goza_checkin',
                    'icon' => '📋',
                    'title' => '本陣受付・集金・備品引渡',
                    'subtitle' => "{$tt->name} 9時受付・集金・許可証・ゴミ袋",
                    'url' => route('timetables.goza.checkin.index', $tt),
                    'badge' => '当日ござ市',
                    'keywords' => '受付 集金 現金 チェックイン ゴミ袋 許可証 貸出 返却',
                    'allowed' => $user->can('viewAny', GozaDayCheckin::class),
                    'ops_priority' => 3,
                    'plan_priority' => 25,
                ],
                [
                    'key' => 'goza_patrol',
                    'icon' => '🦺',
                    'title' => '設営巡回＆消火器持参配布',
                    'subtitle' => "{$tt->name} 10時設営確認・消火器持参・17時回収",
                    'url' => route('timetables.goza.setup-patrol.index', $tt),
                    'badge' => '当日ござ市',
                    'keywords' => '設営巡回 パトロール 消火器 持参 配布 回収',
                    'allowed' => $user->can('viewAny', GozaDayCheckin::class),
                    'ops_priority' => 4,
                    'plan_priority' => 26,
                ],
                [
                    'key' => 'goza_incidents',
                    'icon' => '🚨',
                    'title' => '現場インシデント記録',
                    'subtitle' => "{$tt->name} 越境・ゴミ違反・破損等の即時記録",
                    'url' => route('timetables.goza.incidents.index', $tt),
                    'badge' => '当日ござ市',
                    'keywords' => 'インシデント 違反 トラブル 越境 破損',
                    'allowed' => $user->can('viewAny', GozaIncident::class),
                    'ops_priority' => 6,
                    'plan_priority' => 27,
                ],
            ]);
        }

        $catalog = array_merge($catalog, [
            [
                'key' => 'goza_applications',
                'icon' => '📝',
                'title' => 'ござ市 申込一覧・審査・抽選',
                'subtitle' => 'Web申込/紙FAX登録・審査ランク・通知',
                'url' => route('goza.applications.index', $edQuery),
                'badge' => 'ござ市',
                'keywords' => 'ござ市 申込 審査 当落 抽選 通知',
                'allowed' => $user->can('viewAny', GozaApplication::class),
                'ops_priority' => 32,
                'plan_priority' => 3,
            ],
            [
                'key' => 'goza_import',
                'icon' => '📤',
                'title' => 'Web申込 28項目CSVインポート',
                'subtitle' => '外部申込CSVのクレンジング＆取込',
                'url' => route('goza.applications.import'),
                'badge' => 'ござ市',
                'keywords' => 'csv インポート 取込 28項目 申込',
                'allowed' => $user->can('import', GozaApplication::class),
                'ops_priority' => 70,
                'plan_priority' => 15,
            ],
            [
                'key' => 'goza_equipments',
                'icon' => '🧮',
                'title' => '貸出備品集計・発注・搬出',
                'subtitle' => '在庫不足判定・レンタル発注・搬出入連携',
                'url' => route('goza.equipments.summary', $edQuery),
                'badge' => 'ござ市',
                'keywords' => '備品集計 レンタル 発注 不足 搬出入連携',
                'allowed' => $user->can('viewAny', Equipment::class),
                'ops_priority' => 45,
                'plan_priority' => 16,
            ],
            [
                'key' => 'goza_settlement',
                'icon' => '💹',
                'title' => '事後精算＆年度評価確定',
                'subtitle' => '実収支集計・次回審査向け評価(○●★)',
                'url' => route('goza.settlement.index', $edQuery),
                'badge' => 'ござ市',
                'keywords' => '精算 収支 年度評価 振り返り',
                'allowed' => $user->can('viewAny', Vendor::class),
                'ops_priority' => 55,
                'plan_priority' => 28,
            ],
            [
                'key' => 'goza_pricing',
                'icon' => '💴',
                'title' => '料金・貸出単価設定',
                'subtitle' => '出店料・貸出備品・ゴミ袋単価マスター',
                'url' => route('goza.pricing.index'),
                'badge' => '設定',
                'keywords' => '料金 単価 出店料 ゴミ袋 マスター',
                'allowed' => $user->can('viewAny', GozaFeeMaster::class),
                'ops_priority' => 80,
                'plan_priority' => 30,
            ],
            [
                'key' => 'staff',
                'icon' => '👷',
                'title' => 'スタッフ名簿・QR名札',
                'subtitle' => 'スタッフ管理・CSV・QR名札一括印刷',
                'url' => route('staff.index'),
                'badge' => 'リソース',
                'keywords' => 'スタッフ 名簿 qr 名札 ボランティア',
                'allowed' => $user->can('viewAny', Staff::class),
                'ops_priority' => 28,
                'plan_priority' => 17,
            ],
            [
                'key' => 'organizations',
                'icon' => '🏛️',
                'title' => '組織管理・組織図',
                'subtitle' => '実行委員会の部門・係・役職・PDF出力',
                'url' => route('organizations.index'),
                'badge' => 'リソース',
                'keywords' => '組織 組織図 実行委員会 部門 役職',
                'allowed' => $user->can('viewAny', OrganizationUnit::class),
                'ops_priority' => 75,
                'plan_priority' => 29,
            ],
            [
                'key' => 'vendors',
                'icon' => '🏪',
                'title' => '出展・出店者マスター',
                'subtitle' => '屋号・連絡先・過去評価・相性NG管理',
                'url' => route('vendors.index'),
                'badge' => 'リソース',
                'keywords' => '出店者 出展者 屋台 相性ng 評価',
                'allowed' => $user->can('viewAny', Vendor::class),
                'ops_priority' => 38,
                'plan_priority' => 18,
            ],
            [
                'key' => 'equipments',
                'icon' => '📦',
                'title' => '機材・備品一覧',
                'subtitle' => '保有在庫・レンタル・三方幕規格管理',
                'url' => route('equipments.index'),
                'badge' => 'リソース',
                'keywords' => '機材 備品 在庫 テント 三方幕',
                'allowed' => $user->can('viewAny', Equipment::class),
                'ops_priority' => 62,
                'plan_priority' => 19,
            ],
            [
                'key' => 'equipment_patterns',
                'icon' => '🧩',
                'title' => '搬出入パターン',
                'subtitle' => '機材セット・定型搬出入テンプレート管理',
                'url' => route('equipment-patterns.index'),
                'badge' => 'リソース',
                'keywords' => '搬出入 パターン テンプレート セット 機材 備品',
                'allowed' => $user->can('viewAny', EquipmentLogisticsPattern::class),
                'ops_priority' => 64,
                'plan_priority' => 24,
            ],
            [
                'key' => 'locations',
                'icon' => '📍',
                'title' => '拠点マスター',
                'subtitle' => '倉庫・駐車場・詰所台帳',
                'url' => route('locations.index'),
                'badge' => 'リソース',
                'keywords' => '拠点 倉庫 駐車場 詰所',
                'allowed' => $user->can('viewAny', Location::class),
                'ops_priority' => 65,
                'plan_priority' => 31,
            ],
            [
                'key' => 'location_types',
                'icon' => '🏢',
                'title' => '拠点タイプ管理',
                'subtitle' => '倉庫・駐車場・詰所などの拠点区分定義',
                'url' => route('location-types.index'),
                'badge' => 'リソース',
                'keywords' => '拠点タイプ 拠点 区分 分類 マスター',
                'allowed' => $user->can('viewAny', LocationType::class),
                'ops_priority' => 66,
                'plan_priority' => 31,
            ],
            [
                'key' => 'lanes_master',
                'icon' => '🏷️',
                'title' => '担当班マスター',
                'subtitle' => '班名・テーマカラー・標準役割',
                'url' => route('lanes.index'),
                'badge' => 'リソース',
                'keywords' => '担当班 マスター 色 アイコン',
                'allowed' => $user->can('viewAny', Lane::class),
                'ops_priority' => 85,
                'plan_priority' => 32,
            ],
            [
                'key' => 'festival_editions',
                'icon' => '🗓️',
                'title' => '開催回次管理',
                'subtitle' => '年度別開催回次・1日目/2日目統括',
                'url' => route('festival-editions.index'),
                'badge' => '設定',
                'keywords' => '開催回次 年度 第回 エディション',
                'allowed' => $user->can('viewAny', FestivalEdition::class),
                'ops_priority' => 90,
                'plan_priority' => 33,
            ],
            [
                'key' => 'layout_areas',
                'icon' => '📐',
                'title' => '会場エリアマスター',
                'subtitle' => '配置計画で共有する会場エリア定義',
                'url' => route('layout-areas.index'),
                'badge' => 'リソース',
                'keywords' => '会場エリア ゾーン エリア',
                'allowed' => $user->can('viewAny', LayoutArea::class),
                'ops_priority' => 91,
                'plan_priority' => 34,
            ],
            [
                'key' => 'site_base_maps',
                'icon' => '🗾',
                'title' => '白地図マスター',
                'subtitle' => 'CAD白地図SVG・縮尺台帳',
                'url' => route('site-base-maps.index'),
                'badge' => 'リソース',
                'keywords' => '白地図 マスター cad svg',
                'allowed' => $user->can('viewAny', SiteBaseMap::class),
                'ops_priority' => 92,
                'plan_priority' => 35,
            ],
            [
                'key' => 'users',
                'icon' => '🔐',
                'title' => 'ユーザー管理',
                'subtitle' => '本部アカウント・管理者/オペレーター/閲覧者権限',
                'url' => route('users.index'),
                'badge' => '設定',
                'keywords' => 'ユーザー アカウント 権限 管理者',
                'allowed' => $user->can('viewAny', User::class),
                'ops_priority' => 95,
                'plan_priority' => 36,
            ],
            [
                'key' => 'manual',
                'icon' => '📖',
                'title' => '操作マニュアル',
                'subtitle' => '全機能カタログ・シナリオ別操作手順',
                'url' => route('manual.index'),
                'badge' => 'ガイド',
                'keywords' => 'マニュアル ヘルプ 使い方 ガイド',
                'allowed' => true,
                'ops_priority' => 70,
                'plan_priority' => 22,
            ],
        ]);

        return array_values(array_filter($catalog, static fn (array $item): bool => (bool) $item['allowed']));
    }

    /**
     * キーワード未入力時のおすすめ画面ショートカットを取得
     *
     * @return array<int, array<string, mixed>>
     */
    protected function getRecommendedScreens(User $user, WorkspaceContextDTO $context, int $limit): array
    {
        $catalog = $this->buildScreenCatalog($user, $context);
        $priorityKey = $context->mode === WorkspaceMode::Operations ? 'ops_priority' : 'plan_priority';

        usort($catalog, static fn (array $a, array $b): int => $a[$priorityKey] <=> $b[$priorityKey]);

        return array_map(
            static fn (array $item): array => (new GlobalSearchResultDTO(
                category: 'screens',
                categoryLabel: '画面ジャンプ',
                icon: $item['icon'],
                title: $item['title'],
                subtitle: $item['subtitle'],
                url: $item['url'],
                badge: $item['badge'],
            ))->toArray(),
            array_slice($catalog, 0, $limit)
        );
    }

    /**
     * 画面カタログのキーワード検索
     *
     * @return array<int, array<string, mixed>>
     */
    protected function searchScreens(string $keyword, User $user, WorkspaceContextDTO $context, int $limit): array
    {
        $needle = mb_strtolower($keyword);
        $catalog = $this->buildScreenCatalog($user, $context);
        $matched = [];

        foreach ($catalog as $item) {
            $haystack = mb_strtolower($item['title'].' '.$item['subtitle'].' '.$item['keywords'].' '.$item['badge']);
            if (str_contains($haystack, $needle)) {
                $matched[] = (new GlobalSearchResultDTO(
                    category: 'screens',
                    categoryLabel: '画面ジャンプ',
                    icon: $item['icon'],
                    title: $item['title'],
                    subtitle: $item['subtitle'],
                    url: $item['url'],
                    badge: $item['badge'],
                ))->toArray();
            }

            if (count($matched) >= $limit) {
                break;
            }
        }

        return $matched;
    }
}
