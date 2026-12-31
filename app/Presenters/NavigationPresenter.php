<?php

namespace App\Presenters;

use App\DTOs\WorkspaceContextDTO;
use App\Enums\TimetableStatus;
use App\Enums\WorkspaceMode;
use App\Models\FestivalEdition;
use App\Models\GozaFeeMaster;
use App\Models\Timetable;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class NavigationPresenter
{
    /**
     * @param  Collection<int, Timetable>  $navTimetables
     */
    public function __construct(
        protected Collection $navTimetables,
        protected ?Timetable $activeTimetable = null,
        protected ?WorkspaceContextDTO $workspaceContext = null,
    ) {}

    public function workspaceContext(): ?WorkspaceContextDTO
    {
        return $this->workspaceContext;
    }

    public function selectedTimetable(): ?Timetable
    {
        if ($this->workspaceContext !== null) {
            return $this->workspaceContext->timetable;
        }

        return $this->targetPrintTimetable();
    }

    public function selectedEdition(): ?FestivalEdition
    {
        return $this->workspaceContext?->edition;
    }

    /**
     * 選択中開催回次に属する運行日一覧を取得
     *
     * @return Collection<int, Timetable>
     */
    public function editionTimetables(): Collection
    {
        return $this->workspaceContext?->editionTimetables ?? collect();
    }

    public function workspaceMode(): WorkspaceMode
    {
        return $this->workspaceContext?->mode ?? WorkspaceMode::Planning;
    }

    public function isOperationsMode(): bool
    {
        return $this->workspaceMode() === WorkspaceMode::Operations;
    }

    /**
     * 幅広キャンバス画面（進行表・タイムライン・図面エディタ）では初期折りたたみとするか
     */
    public function shouldDefaultCollapseSidebar(): bool
    {
        return request()->routeIs('timetable.index')
            || request()->routeIs('equipments.rentals.breakdown')
            || request()->routeIs('site-maps.editor')
            || request()->routeIs('visitor-maps.editor')
            || request()->routeIs('visitor-maps.preview');
    }

    public function isPdfReportsGroupActive(): bool
    {
        return request()->routeIs('pdf-reports.*');
    }

    public function isMatrixGroupActive(): bool
    {
        return request()->routeIs('timetable.index')
            || request()->routeIs('timetables.show');
    }

    public function isTasksGroupActive(): bool
    {
        return request()->routeIs('tasks.*')
            || request()->routeIs('task-groups.*');
    }

    public function isAssignmentsGroupActive(): bool
    {
        return request()->routeIs('assignments.*');
    }

    public function isGozaRosterGroupActive(): bool
    {
        return request()->routeIs('goza.roster.*');
    }

    public function isVisitorMapsGroupActive(): bool
    {
        return request()->routeIs('visitor-maps.*');
    }

    public function isBoothFacilityMastersGroupActive(): bool
    {
        return request()->routeIs('booth-facility-masters.*');
    }

    public function isMapsGroupActive(): bool
    {
        return request()->routeIs('site-maps.*');
    }

    public function isGozaOpsGroupActive(): bool
    {
        return request()->routeIs('goza.checkin.*')
            || request()->routeIs('goza.incidents.*');
    }

    public function isGozaSummaryGroupActive(): bool
    {
        return request()->routeIs('goza.settlement.*');
    }

    public function isStaffMasterGroupActive(): bool
    {
        return request()->routeIs('staff.*')
            || request()->routeIs('organizations.*')
            || request()->routeIs('sections.*');
    }

    public function isVendorMasterGroupActive(): bool
    {
        return request()->routeIs('vendors.*')
            || request()->routeIs('goza.pricing.*');
    }

    public function isTimetablesGroupActive(): bool
    {
        return request()->routeIs('timetables.index');
    }

    public function isEquipmentOpsGroupActive(): bool
    {
        return request()->routeIs('equipments.requirements.*', 'equipments.rentals.*');
    }

    public function isAssetMasterGroupActive(): bool
    {
        return (request()->routeIs('equipments.*')
                && ! request()->routeIs('equipments.requirements.*', 'equipments.rentals.*'))
            || request()->routeIs('locations.*')
            || request()->routeIs('areas.*')
            || request()->routeIs('site-base-maps.*');
    }

    public function isSystemMasterGroupActive(): bool
    {
        return request()->routeIs('festival-editions.*')
            || request()->routeIs('users.*');
    }

    /**
     * 人員・組織セクションタブ定義
     *
     * @return list<array{key: string, label: string, icon: string, url: string}>
     */
    public static function staffMasterTabs(): array
    {
        return [
            ['key' => 'staff', 'label' => 'スタッフ名簿', 'icon' => '👷', 'url' => route('staff.index')],
            ['key' => 'organizations', 'label' => '組織管理・組織図', 'icon' => '🏛️', 'url' => route('organizations.index')],
            ['key' => 'sections', 'label' => '担当班マスター', 'icon' => '🏷️', 'url' => route('sections.index')],
        ];
    }

    /**
     * 出店者・料金設定セクションタブ定義
     *
     * @return list<array{key: string, label: string, icon: string, url: string}>
     */
    public static function vendorMasterTabs(?User $user = null): array
    {
        $tabs = [
            ['key' => 'vendors', 'label' => '出展・出店者マスター', 'icon' => '🏪', 'url' => route('vendors.index')],
        ];
        if ($user?->can('viewAny', GozaFeeMaster::class)) {
            $tabs[] = ['key' => 'goza-pricing', 'label' => '料金・貸出単価設定', 'icon' => '💴', 'url' => route('goza.pricing.index')];
        }

        return $tabs;
    }

    /**
     * 開催・システム管理セクションタブ定義
     *
     * @return list<array{key: string, label: string, icon: string, url: string}>
     */
    public static function systemMasterTabs(?User $user = null): array
    {
        $tabs = [
            ['key' => 'festival-editions', 'label' => '開催回次', 'icon' => '🗓️', 'url' => route('festival-editions.index')],
        ];
        if ($user?->can('viewAny', User::class)) {
            $tabs[] = ['key' => 'users', 'label' => 'ユーザー管理', 'icon' => '🔐', 'url' => route('users.index')];
        }

        return $tabs;
    }

    /**
     * 資機材手配・レンタル（年次業務）セクションタブ定義
     *
     * @return list<array{key: string, label: string, icon: string, url: string}>
     */
    public static function equipmentOpsTabs(?int $editionId = null): array
    {
        $editionQuery = $editionId !== null ? ['festival_edition_id' => $editionId] : [];

        return [
            ['key' => 'requirements', 'label' => '年次必要数・在庫', 'icon' => '🧮', 'url' => route('equipments.requirements.index', $editionQuery)],
            ['key' => 'rentals', 'label' => 'レンタル数量・料金', 'icon' => '💴', 'url' => route('equipments.rentals.index', $editionQuery)],
            ['key' => 'rental-breakdown', 'label' => 'レンタル料内訳表', 'icon' => '📊', 'url' => route('equipments.rentals.breakdown', $editionQuery)],
        ];
    }

    /**
     * 機材・拠点・会場セクションタブ定義（永続マスター）
     *
     * @return list<array{key: string, label: string, icon: string, url: string}>
     */
    public static function assetMasterTabs(): array
    {
        return [
            ['key' => 'equipments', 'label' => '機材・備品', 'icon' => '📦', 'url' => route('equipments.index')],
            ['key' => 'locations', 'label' => '拠点マスター', 'icon' => '📍', 'url' => route('locations.index')],
            ['key' => 'areas', 'label' => 'エリアマスター', 'icon' => '📐', 'url' => route('areas.index')],
            ['key' => 'site-base-maps', 'label' => '白地図マスター', 'icon' => '🗾', 'url' => route('site-base-maps.index')],
        ];
    }

    /**
     * 予定・カレンダーセクションタブ定義
     *
     * @return list<array{key: string, label: string, icon: string, url: string}>
     */
    public static function scheduleTabs(): array
    {
        return [
            ['key' => 'calendar', 'label' => '総合カレンダー', 'icon' => '📅', 'url' => route('calendar.index')],
            ['key' => 'schedules', 'label' => 'スケジュール管理', 'icon' => '📋', 'url' => route('schedules.index')],
        ];
    }

    /**
     * ござ市 当日運営セクションタブ定義
     *
     * @return list<array{key: string, label: string, icon: string, url: string}>
     */
    public static function gozaOpsTabs(?int $editionId = null): array
    {
        $editionQuery = $editionId !== null ? ['festival_edition_id' => $editionId] : [];

        return [
            ['key' => 'goza-checkin', 'label' => '当日受付・集金', 'icon' => '🧾', 'url' => route('goza.checkin.index', $editionQuery)],
            ['key' => 'goza-incidents', 'label' => 'インシデント記録', 'icon' => '🚨', 'url' => route('goza.incidents.index', $editionQuery)],
        ];
    }

    /**
     * 選択中またはデフォルト運行計画を取得
     */
    public function targetPrintTimetable(): ?Timetable
    {
        if ($this->activeTimetable) {
            return $this->activeTimetable;
        }

        if ($this->workspaceContext?->timetable) {
            return $this->workspaceContext->timetable;
        }

        $active = $this->navTimetables->firstWhere('status', TimetableStatus::Active->value);
        if ($active) {
            return $active;
        }

        if ($this->navTimetables->isEmpty()) {
            return null;
        }

        $now = Carbon::now();

        return $this->navTimetables->sortBy(function (Timetable $t) use ($now): int {
            $targetDateStr = $t->target_date?->format('Y-m-d') ?? (string) $t->target_date;
            $startDateTime = Carbon::parse($targetDateStr.' '.$t->start_time);
            $endDateTime = Carbon::parse($targetDateStr.' '.$t->end_time);

            if ($t->status === TimetableStatus::Active->value || ($now->gte($startDateTime) && $now->lte($endDateTime))) {
                return 0;
            }

            return min(
                (int) abs($now->diffInSeconds($startDateTime, false)),
                (int) abs($now->diffInSeconds($endDateTime, false))
            );
        })->first();
    }
}
