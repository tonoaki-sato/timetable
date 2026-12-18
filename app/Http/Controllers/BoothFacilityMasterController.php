<?php

namespace App\Http\Controllers;

use App\Actions\BoothFacility\CopyBoothFacilityMastersAction;
use App\DTOs\BoothFacilityFilterDTO;
use App\DTOs\BoothFacilitySummaryDTO;
use App\DTOs\CopyBoothFacilityMastersOptionsDTO;
use App\Enums\BoothFacilityCategory;
use App\Enums\BoothType;
use App\Enums\ParticipationDay;
use App\Http\Requests\CopyBoothFacilityMastersRequest;
use App\Http\Requests\StoreBoothFacilityMasterRequest;
use App\Http\Requests\UpdateBoothFacilityMasterRequest;
use App\Models\BoothFacilityMaster;
use App\Models\FestivalEdition;
use App\Repositories\Contracts\FestivalEditionRepositoryInterface;
use App\Services\BoothFacilityMasterService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BoothFacilityMasterController extends Controller
{
    /**
     * @var list<string>
     */
    protected const array INDEX_QUERY_KEYS = [
        'categories',
        'area_id',
        'participation_days',
        'search',
        'sort',
        'direction',
        'page',
    ];

    public function __construct(
        protected BoothFacilityMasterService $masterService,
        protected FestivalEditionRepositoryInterface $editionRepository,
        protected CopyBoothFacilityMastersAction $copyAction,
    ) {}

    /**
     * ブース・設備マスター一覧およびサマリー表示
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', BoothFacilityMaster::class);

        $edition = $this->masterService->resolveEdition($request);
        $editions = $this->masterService->getAllEditions();

        $filter = BoothFacilityFilterDTO::fromArray($request->only([
            'categories',
            'area_id',
            'participation_days',
            'search',
            'sort',
            'direction',
        ]));

        $page = $request->integer('page');
        $returnQuery = $filter->toReturnQuery($page > 1 ? $page : null);

        if (! $edition instanceof FestivalEdition) {
            return view('booth_facility_masters.index', [
                'edition' => null,
                'otherEditions' => new Collection,
                'filter' => $filter,
                'returnQuery' => [],
                'summary' => new BoothFacilitySummaryDTO(0, 0, 0, [], [], [], [], []),
                'masters' => null,
                'areas' => new Collection,
                'categories' => BoothFacilityCategory::cases(),
                'boothCategories' => BoothFacilityCategory::boothCases(),
                'facilityCategories' => BoothFacilityCategory::facilityCases(),
                'participationDays' => ParticipationDay::cases(),
                'boothTypes' => BoothType::cases(),
                'equipments' => new Collection,
                'vendors' => new Collection,
            ]);
        }

        $areas = $this->masterService->getSelectableAreas($edition);
        $summary = $this->masterService->buildSummary($edition, $areas);
        $masters = $this->masterService->paginate($edition, $filter);

        $equipments = $this->masterService->getEquipmentsForSelect();
        $vendors = $this->masterService->getVendorsForSelect();

        $otherEditions = $editions
            ->reject(static fn (FestivalEdition $e): bool => (int) $e->id === (int) $edition->id)
            ->values();

        return view('booth_facility_masters.index', [
            'edition' => $edition,
            'otherEditions' => $otherEditions,
            'filter' => $filter,
            'returnQuery' => $returnQuery,
            'summary' => $summary,
            'masters' => $masters,
            'areas' => $areas,
            'categories' => BoothFacilityCategory::cases(),
            'boothCategories' => BoothFacilityCategory::boothCases(),
            'facilityCategories' => BoothFacilityCategory::facilityCases(),
            'participationDays' => ParticipationDay::cases(),
            'boothTypes' => BoothType::cases(),
            'equipments' => $equipments,
            'vendors' => $vendors,
        ]);
    }

    /**
     * ブース・設備マスターの新規登録
     */
    public function store(StoreBoothFacilityMasterRequest $request): RedirectResponse
    {
        $this->authorize('create', BoothFacilityMaster::class);

        $validated = $request->validated();
        $edition = $this->editionRepository->findById((int) $validated['festival_edition_id']);
        abort_if(! $edition instanceof FestivalEdition, 404);

        $master = $this->masterService->create($edition, $validated);
        $displayName = $master->presenter()->displayName();

        return $this->redirectToIndex($request)
            ->with('status', "ブース・設備「{$displayName}」を登録しました。");
    }

    /**
     * ブース・設備マスターの更新
     */
    public function update(
        UpdateBoothFacilityMasterRequest $request,
        BoothFacilityMaster $boothFacilityMaster
    ): RedirectResponse {
        $this->authorize('update', $boothFacilityMaster);

        $updated = $this->masterService->update($boothFacilityMaster, $request->validated());
        $displayName = $updated->presenter()->displayName();

        return $this->redirectToIndex($request)
            ->with('status', "ブース・設備「{$displayName}」を更新しました。");
    }

    /**
     * ブース・設備マスターの削除
     */
    public function destroy(Request $request, BoothFacilityMaster $boothFacilityMaster): RedirectResponse
    {
        $this->authorize('delete', $boothFacilityMaster);

        $displayName = $boothFacilityMaster->presenter()->displayName();
        $this->masterService->delete($boothFacilityMaster);

        return $this->redirectToIndex($request)
            ->with('status', "ブース・設備「{$displayName}」を削除しました。");
    }

    /**
     * 別開催回次からブース・設備マスターをコピー
     */
    public function copyFrom(CopyBoothFacilityMastersRequest $request): RedirectResponse
    {
        $this->authorize('create', BoothFacilityMaster::class);

        $validated = $request->validated();
        $sourceEdition = $this->editionRepository->findById((int) $validated['source_festival_edition_id']);
        $targetEdition = $this->editionRepository->findById((int) $validated['target_festival_edition_id']);
        abort_if(! $sourceEdition instanceof FestivalEdition || ! $targetEdition instanceof FestivalEdition, 404);

        $result = $this->copyAction->execute(new CopyBoothFacilityMastersOptionsDTO(
            sourceEdition: $sourceEdition,
            targetEdition: $targetEdition,
            overwrite: (bool) $validated['overwrite'],
            copyMapPlacements: (bool) $validated['copy_map_placements'],
        ));

        return $this->redirectToIndex($request)
            ->with(
                'status',
                "「{$sourceEdition->name}」からブース・設備マスター {$result['masters_count']}件"
                .($result['placements_count'] > 0 ? "・会場図面配置 {$result['placements_count']}件" : '')
                .'をコピーしました。'
            );
    }

    /**
     * 一覧の絞り込み・ソート・ページ状態を維持してリダイレクト
     */
    protected function redirectToIndex(Request $request): RedirectResponse
    {
        $rawQuery = $request->input('return_query', []);
        $query = [];

        if (is_array($rawQuery)) {
            foreach (self::INDEX_QUERY_KEYS as $key) {
                $val = $rawQuery[$key] ?? null;
                if ($val !== null && $val !== '' && ! is_array($val)) {
                    $query[$key] = (string) $val;
                }
            }
        }

        return redirect()->route('booth-facility-masters.index', $query);
    }
}
