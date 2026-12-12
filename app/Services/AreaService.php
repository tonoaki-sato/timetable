<?php

namespace App\Services;

use App\Models\Area;
use App\Models\Location;
use App\Repositories\Contracts\AreaRepositoryInterface;
use App\Repositories\Contracts\LocationRepositoryInterface;
use DomainException;
use Illuminate\Database\Eloquent\Collection;

class AreaService
{
    public function __construct(
        protected AreaRepositoryInterface $areaRepository,
        protected LocationRepositoryInterface $locationRepository,
    ) {}

    /**
     * エリアマスター一覧画面用データを取得
     *
     * @return array{areas: Collection<int, Area>, locations: Collection<int, Location>}
     */
    public function getIndexViewData(): array
    {
        return [
            'areas' => $this->areaRepository->getAllWithCountsAndLocation(),
            'locations' => $this->locationRepository->getAllOrdered(),
        ];
    }

    /**
     * エリアを新規作成
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Area
    {
        $displayOrder = isset($data['display_order']) && $data['display_order'] !== ''
            ? (int) $data['display_order']
            : ($this->areaRepository->getMaxDisplayOrder() + 1);

        return $this->areaRepository->create([
            'location_id' => ! empty($data['location_id']) ? (int) $data['location_id'] : null,
            'name' => trim((string) $data['name']),
            'notes' => isset($data['notes']) && trim((string) $data['notes']) !== '' ? trim((string) $data['notes']) : null,
            'display_order' => $displayOrder,
            'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : true,
        ]);
    }

    /**
     * エリアを更新
     *
     * @param  array<string, mixed>  $data
     */
    public function update(Area $area, array $data): Area
    {
        $payload = [
            'location_id' => ! empty($data['location_id']) ? (int) $data['location_id'] : null,
            'name' => trim((string) $data['name']),
            'notes' => isset($data['notes']) && trim((string) $data['notes']) !== '' ? trim((string) $data['notes']) : null,
            'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : $area->is_active,
        ];

        if (isset($data['display_order']) && $data['display_order'] !== '') {
            $payload['display_order'] = (int) $data['display_order'];
        }

        return $this->areaRepository->update($area, $payload);
    }

    /**
     * エリアを削除（使用中は例外送出）
     */
    public function delete(Area $area): bool
    {
        if ($this->areaRepository->countMasters($area) > 0) {
            throw new DomainException("エリア「{$area->name}」はブース・設備マスターで使用されているため削除できません。");
        }

        return $this->areaRepository->delete($area);
    }

    /**
     * エリア表示順を一括更新
     *
     * @param  array<int, int>  $areaIds
     */
    public function reorder(array $areaIds): void
    {
        $this->areaRepository->reorder($areaIds);
    }
}
