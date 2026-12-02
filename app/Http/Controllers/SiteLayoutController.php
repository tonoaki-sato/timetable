<?php

namespace App\Http\Controllers;

use App\DTOs\LayoutItemFilterDTO;
use App\Enums\BoothCategory;
use App\Enums\FacilityType;
use App\Enums\Goza\GozaFireUsageType;
use App\Http\Requests\CopyLayoutItemsRequest;
use App\Http\Requests\StoreLayoutItemRequest;
use App\Http\Requests\UpdateLayoutItemRequest;
use App\Models\LayoutItem;
use App\Models\LayoutMap;
use App\Models\Timetable;
use App\Services\GozaPlacementValidationService;
use App\Services\SiteLayoutService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SiteLayoutController extends Controller
{
    public function __construct(
        protected SiteLayoutService $siteLayoutService,
        protected GozaPlacementValidationService $placementValidationService,
    ) {}

    /**
     * 配置計画・一覧統合画面（サマリー集計＋出店ブース・インフラ設備統合一覧）
     */
    public function index(Request $request, Timetable $timetable): View
    {
        $this->authorize('viewAny', LayoutMap::class);

        $map = $this->siteLayoutService->getLayoutMap($timetable);
        $baseMap = $this->siteLayoutService->resolveActiveBaseMap($timetable);
        $filter = LayoutItemFilterDTO::fromArray($request->query());

        $items = $this->siteLayoutService->paginateItems($map, $filter, $baseMap);
        $vendors = $this->siteLayoutService->getVendorsForSelect($timetable);
        $areas = $this->siteLayoutService->getAreasForMap($map, false);
        $summary = $this->siteLayoutService->getSummary($map, $areas, $baseMap);
        $areaCounts = $this->siteLayoutService->getAreaItemCounts($map);
        $gozaApplications = $this->siteLayoutService->getGozaApplicationsForSelect($timetable);
        $masterEquipments = $this->siteLayoutService->getEquipmentsForSelect();
        $nextCodeSuggestions = $this->siteLayoutService->getNextCodeSuggestions($map, $areas);
        $unassignedApprovedAppsCount = $this->siteLayoutService->getUnassignedApprovedApplicationsCount($timetable, $map);
        $placementValidation = $this->placementValidationService->validateForTimetable($timetable);
        $otherTimetables = Timetable::query()
            ->where('id', '!=', $timetable->id)
            ->orderByDesc('target_date')
            ->orderBy('id')
            ->get();

        return view('site_layouts.index', [
            'timetable' => $timetable,
            'map' => $map,
            'summary' => $summary,
            'items' => $items,
            'vendors' => $vendors,
            'filter' => $filter,
            'areas' => $areas,
            'totalMapItemsCount' => $areaCounts['total_items'],
            'areaItemCounts' => $areaCounts['area_totals'],
            'boothCategories' => BoothCategory::cases(),
            'facilityTypes' => FacilityType::cases(),
            'fireUsageTypes' => GozaFireUsageType::cases(),
            'gozaApplications' => $gozaApplications,
            'masterEquipments' => $masterEquipments,
            'nextCodeSuggestions' => $nextCodeSuggestions,
            'unassignedApprovedAppsCount' => $unassignedApprovedAppsCount,
            'placementValidation' => $placementValidation,
            'otherTimetables' => $otherTimetables,
        ]);
    }

    /**
     * 配置アイテムの新規登録
     */
    public function storeBooth(StoreLayoutItemRequest $request, Timetable $timetable): RedirectResponse
    {
        $this->authorize('create', LayoutMap::class);

        $map = $this->siteLayoutService->getLayoutMap($timetable);
        $item = $this->siteLayoutService->storeItem($map, $request->validated());

        return redirect()->back()->with('success', '配置情報（'.$item->code.'）を新規登録しました。');
    }

    /**
     * 配置アイテムの更新
     */
    public function updateBooth(UpdateLayoutItemRequest $request, Timetable $timetable, LayoutItem $item): RedirectResponse
    {
        $this->authorize('update', LayoutMap::class);

        $this->siteLayoutService->updateItem($item, $request->validated());

        return redirect()->back()->with('success', '配置情報（'.$item->code.'）を更新しました。');
    }

    /**
     * 配置アイテムの削除
     */
    public function destroyBooth(Timetable $timetable, LayoutItem $item): RedirectResponse
    {
        $this->authorize('delete', LayoutMap::class);

        $code = $item->code;
        $name = $item->presenter()->displayName();
        $this->siteLayoutService->deleteItem($item);

        return redirect()->back()->with('success', '配置「'.$name.'（'.$code.'）」を削除しました。');
    }

    /**
     * 別日程（例: 1日目→2日目）の配置一覧を複製
     */
    public function copyFrom(CopyLayoutItemsRequest $request, Timetable $timetable): RedirectResponse
    {
        $this->authorize('create', LayoutMap::class);

        $validated = $request->validated();
        $sourceTimetable = Timetable::findOrFail((int) $validated['source_timetable_id']);
        $overwrite = (bool) ($validated['overwrite'] ?? false);
        $copyMapPlacements = (bool) ($validated['copy_map_placements'] ?? false);

        $result = $this->siteLayoutService->copyFromTimetable($sourceTimetable, $timetable, $overwrite, $copyMapPlacements);
        $placementNote = $result['placements'] > 0 ? "（白地図配置 {$result['placements']} 件を含む）" : '';

        return redirect()
            ->route('timetables.layouts.index', $timetable)
            ->with('success', "「{$sourceTimetable->name}」から {$result['items']} 件の配置情報を複製しました{$placementNote}。");
    }
}
