<?php

namespace App\Services;

use App\DTOs\BoothFacilityFilterDTO;
use App\DTOs\BoothFacilitySummaryDTO;
use App\Enums\BoothFacilityCategory;
use App\Enums\BoothType;
use App\Enums\ParticipationDay;
use App\Enums\SiteMapType;
use App\Models\Area;
use App\Models\BoothFacilityMaster;
use App\Models\Equipment;
use App\Models\FestivalEdition;
use App\Models\GozaApplication;
use App\Models\SiteMap;
use App\Models\Vendor;
use App\Repositories\Contracts\AreaRepositoryInterface;
use App\Repositories\Contracts\BoothFacilityMasterRepositoryInterface;
use App\Repositories\Contracts\EquipmentRepositoryInterface;
use App\Repositories\Contracts\FestivalEditionRepositoryInterface;
use App\Repositories\Contracts\GozaApplicationRepositoryInterface;
use App\Repositories\Contracts\SiteMapRepositoryInterface;
use App\Repositories\Contracts\VendorRepositoryInterface;
use App\Services\BoothFacility\BoothFacilityCodeSuggester;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BoothFacilityMasterService
{
    public function __construct(
        protected BoothFacilityMasterRepositoryInterface $masterRepository,
        protected AreaRepositoryInterface $areaRepository,
        protected SiteMapRepositoryInterface $siteMapRepository,
        protected EquipmentRepositoryInterface $equipmentRepository,
        protected VendorRepositoryInterface $vendorRepository,
        protected GozaApplicationRepositoryInterface $gozaApplicationRepository,
        protected FestivalEditionRepositoryInterface $editionRepository,
        protected WorkspaceContextService $workspaceContextService,
        protected BoothFacilityCodeSuggester $codeSuggester,
    ) {}

    /**
     * 指定開催回次IDまたはワークスペースコンテキストから対象開催回次を解決
     */
    public function resolveEdition(?int $requestedEditionId = null, ?Request $request = null): ?FestivalEdition
    {
        if ($requestedEditionId !== null && $requestedEditionId > 0) {
            $found = $this->editionRepository->findById($requestedEditionId);
            if ($found instanceof FestivalEdition) {
                return $found;
            }
        }

        $contextEdition = $this->workspaceContextService->getSelectedEdition($request);
        if ($contextEdition instanceof FestivalEdition) {
            return $contextEdition;
        }

        return FestivalEdition::orderedDesc()->first();
    }

    /**
     * 全開催回次一覧を取得
     *
     * @return Collection<int, FestivalEdition>
     */
    public function getAllEditions(): Collection
    {
        return $this->editionRepository->getAllWithCounts();
    }

    /**
     * 開催年次で選択可能なエリア一覧を取得
     *
     * @return Collection<int, Area>
     */
    public function getSelectableAreas(FestivalEdition $edition): Collection
    {
        return $this->areaRepository->getForFestivalEdition($edition);
    }

    /**
     * 開催年次の最新ブース・設備配置図を取得（図面配置状態判定・リンク用）
     */
    public function getActiveBoothSiteMap(FestivalEdition $edition): ?SiteMap
    {
        return $this->siteMapRepository->findLatestForEditionAndType(
            (int) $edition->id,
            SiteMapType::BoothFacility
        );
    }

    /**
     * サマリーカード・集計モーダル用 DTO を生成
     *
     * @param  Collection<int, Area>  $areas
     */
    public function buildSummary(
        FestivalEdition $edition,
        Collection $areas,
        ?SiteMap $siteMap = null,
    ): BoothFacilitySummaryDTO {
        $aggregates = $this->masterRepository->getSummaryAggregates($edition->id, $siteMap?->id);

        $boothCategories = [];
        foreach (BoothFacilityCategory::boothCases() as $category) {
            $boothCategories[$category->value] = [
                'key' => $category->value,
                'label' => $category->label(),
                'icon' => $category->icon(),
                'count' => $aggregates['categories'][$category->value] ?? 0,
                'badge' => $category->badgeClasses(),
            ];
        }

        $facilityCategories = [];
        foreach (BoothFacilityCategory::facilityCases() as $category) {
            $facilityCategories[$category->value] = [
                'key' => $category->value,
                'label' => $category->label(),
                'icon' => $category->icon(),
                'count' => $aggregates['categories'][$category->value] ?? 0,
                'badge' => $category->badgeClasses(),
            ];
        }

        $areaBoothTypes = [];
        foreach ($areas as $area) {
            $types = [];
            foreach (BoothType::cases() as $boothType) {
                $types[] = [
                    'value' => $boothType->value,
                    'label' => $boothType->label(),
                    'count' => $aggregates['area_booth_types'][$area->id][$boothType->value] ?? 0,
                ];
            }

            $areaBoothTypes[] = [
                'area_id' => (int) $area->id,
                'area_name' => (string) $area->name,
                'is_active' => (bool) $area->is_active,
                'total_count' => $aggregates['area_totals'][$area->id] ?? 0,
                'types' => $types,
            ];
        }

        return new BoothFacilitySummaryDTO(
            totalBooths: $aggregates['total_booths'],
            totalFacilities: $aggregates['total_facilities'],
            totalMasters: $aggregates['total_masters'],
            placedCount: $aggregates['placed_count'],
            unplacedCount: $aggregates['unplaced_count'],
            boothCategories: $boothCategories,
            facilityCategories: $facilityCategories,
            areaTotals: $aggregates['area_totals'],
            areaBoothTypes: $areaBoothTypes,
            participationDayCounts: $aggregates['participation_days'],
        );
    }

    /**
     * 一覧をページネーション取得
     */
    public function paginate(
        FestivalEdition $edition,
        BoothFacilityFilterDTO $filter,
        ?SiteMap $siteMap = null,
    ): LengthAwarePaginator {
        return $this->masterRepository->paginate($edition, $filter, $siteMap?->id);
    }

    /**
     * 次期識別コードの入力補助候補を取得
     *
     * @param  Collection<int, Area>  $areas
     * @return array<string, mixed>
     */
    public function getNextCodeSuggestions(FestivalEdition $edition, Collection $areas): array
    {
        return $this->codeSuggester->suggestNextCodes($edition, $areas);
    }

    /**
     * 開催年次に未割当のござ市承認済み申込件数を取得
     */
    public function getUnassignedApprovedApplicationsCount(FestivalEdition $edition): int
    {
        return $this->gozaApplicationRepository->countUnassignedApprovedForEdition((int) $edition->id);
    }

    /**
     * 資機材マスター一覧（セレクト用）を取得
     *
     * @return Collection<int, Equipment>
     */
    public function getEquipmentsForSelect(): Collection
    {
        return $this->equipmentRepository->getAllOrdered();
    }

    /**
     * 出店・出展者一覧（セレクト用）を取得
     *
     * @return Collection<int, Vendor>
     */
    public function getVendorsForSelect(): Collection
    {
        return $this->vendorRepository->getAllForSelect();
    }

    /**
     * ござ市承認済み申込一覧（セレクト用）を取得
     *
     * @return Collection<int, GozaApplication>
     */
    public function getGozaApplicationsForSelect(FestivalEdition $edition): Collection
    {
        return $this->gozaApplicationRepository->getApprovedForEditionForSelect((int) $edition->id);
    }

    /**
     * ブース・設備マスターを新規登録
     *
     * @param  array<string, mixed>  $data
     */
    public function create(FestivalEdition $edition, array $data): BoothFacilityMaster
    {
        return DB::transaction(function () use ($edition, $data): BoothFacilityMaster {
            $payload = $this->normalizeMasterPayload($data);
            $master = $this->masterRepository->create($edition, $payload);

            $this->syncAssignmentAndEquipments($master, $data);

            return $this->masterRepository->findWithRelations($master->id) ?? $master;
        });
    }

    /**
     * ブース・設備マスターを更新
     *
     * @param  array<string, mixed>  $data
     */
    public function update(BoothFacilityMaster $master, array $data): BoothFacilityMaster
    {
        return DB::transaction(function () use ($master, $data): BoothFacilityMaster {
            $payload = $this->normalizeMasterPayload($data);
            $updated = $this->masterRepository->update($master, $payload);

            $this->syncAssignmentAndEquipments($updated, $data);

            return $this->masterRepository->findWithRelations($updated->id) ?? $updated;
        });
    }

    /**
     * ブース・設備マスターを削除
     */
    public function delete(BoothFacilityMaster $master): void
    {
        DB::transaction(function () use ($master): void {
            $this->masterRepository->delete($master);
        });
    }

    /**
     * リクエスト入力値をマスター保存用配列へ正規化
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function normalizeMasterPayload(array $data): array
    {
        $category = BoothFacilityCategory::from((string) $data['category']);
        $participationDay = ParticipationDay::tryFrom((string) ($data['participation_days'] ?? '')) ?? ParticipationDay::Both;
        $gozaAppId = ! empty($data['goza_application_id']) ? (int) $data['goza_application_id'] : null;
        $vendorId = ! empty($data['vendor_id']) ? (int) $data['vendor_id'] : null;

        if ($category->isBooth() && $gozaAppId !== null && $vendorId === null) {
            $app = $this->gozaApplicationRepository->findById($gozaAppId);
            if ($app !== null && $app->vendor_id !== null) {
                $vendorId = (int) $app->vendor_id;
            }
        }

        $boothType = isset($data['booth_type']) && $data['booth_type'] !== ''
            ? (string) $data['booth_type']
            : null;

        return [
            'area_id' => ! empty($data['area_id']) ? (int) $data['area_id'] : null,
            'code' => strtoupper(trim((string) $data['code'])),
            'name' => isset($data['name']) && trim((string) $data['name']) !== '' ? trim((string) $data['name']) : null,
            'category' => $category->value,
            'participation_days' => $participationDay->value,
            'booth_type' => $boothType,
            'vendor_id' => $category->isBooth() ? $vendorId : null,
            'location_description' => isset($data['location_description']) && trim((string) $data['location_description']) !== ''
                ? trim((string) $data['location_description'])
                : null,
            'notes' => isset($data['notes']) && trim((string) $data['notes']) !== ''
                ? trim((string) $data['notes'])
                : null,
        ];
    }

    /**
     * ござ市コマ割当（GozaBoothAssignment）および直接指定資機材を同期
     *
     * @param  array<string, mixed>  $data
     */
    protected function syncAssignmentAndEquipments(BoothFacilityMaster $master, array $data): void
    {
        $gozaAppId = $master->isBooth() && ! empty($data['goza_application_id'])
            ? (int) $data['goza_application_id']
            : null;

        if ($gozaAppId !== null) {
            $boothUnits = isset($data['booth_units']) && $data['booth_units'] !== ''
                ? (float) $data['booth_units']
                : 1.0;

            $master->gozaBoothAssignment()->updateOrCreate(
                ['booth_facility_master_id' => $master->id],
                [
                    'goza_application_id' => $gozaAppId,
                    'booth_units' => $boothUnits,
                ]
            );
            $master->equipments()->delete();

            return;
        }

        $master->gozaBoothAssignment()->delete();
        $master->equipments()->delete();

        $equipments = $data['equipments'] ?? [];
        if (! is_array($equipments)) {
            return;
        }

        $merged = [];
        foreach ($equipments as $row) {
            if (! is_array($row)) {
                continue;
            }
            $eqId = (int) ($row['equipment_id'] ?? 0);
            $qty = (int) ($row['quantity'] ?? 0);
            if ($eqId <= 0 || $qty <= 0) {
                continue;
            }
            $notes = isset($row['notes']) && trim((string) $row['notes']) !== ''
                ? trim((string) $row['notes'])
                : null;

            if (isset($merged[$eqId])) {
                $merged[$eqId]['quantity'] += $qty;
                if ($notes !== null && $merged[$eqId]['notes'] === null) {
                    $merged[$eqId]['notes'] = $notes;
                }
            } else {
                $merged[$eqId] = [
                    'equipment_id' => $eqId,
                    'quantity' => $qty,
                    'notes' => $notes,
                ];
            }
        }

        foreach ($merged as $item) {
            $master->equipments()->create($item);
        }
    }
}
