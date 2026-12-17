<?php

namespace App\DTOs;

use App\Enums\ParticipationDay;
use App\Support\TableQueryOptions;

readonly class BoothFacilityFilterDTO
{
    public function __construct(
        public ?string $group = null,
        public ?int $areaId = null,
        public ?string $category = null,
        public ?string $participationDays = null,
        public ?string $placementStatus = null,
        public ?string $search = null,
        public ?string $sort = null,
        public ?string $direction = null,
        public int $perPage = 50,
    ) {}

    /**
     * リクエスト等の配列データからインスタンスを生成
     *
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $group = isset($data['group']) && in_array($data['group'], ['booth', 'facility'], true)
            ? (string) $data['group']
            : null;

        $participationDays = isset($data['participation_days']) && in_array($data['participation_days'], ParticipationDay::values(), true)
            ? (string) $data['participation_days']
            : null;

        $placementStatus = isset($data['placement_status']) && in_array($data['placement_status'], ['placed', 'unplaced'], true)
            ? (string) $data['placement_status']
            : null;

        return new self(
            group: $group,
            areaId: isset($data['area_id']) && $data['area_id'] !== '' ? (int) $data['area_id'] : null,
            category: isset($data['category']) && $data['category'] !== '' ? (string) $data['category'] : null,
            participationDays: $participationDays,
            placementStatus: $placementStatus,
            search: isset($data['search']) && $data['search'] !== '' ? (string) $data['search'] : null,
            sort: isset($data['sort']) && $data['sort'] !== '' ? (string) $data['sort'] : null,
            direction: isset($data['direction']) && $data['direction'] !== '' ? (string) $data['direction'] : null,
            perPage: TableQueryOptions::resolvePerPage($data['per_page'] ?? null, 50, [25, 50, 100]),
        );
    }
}
