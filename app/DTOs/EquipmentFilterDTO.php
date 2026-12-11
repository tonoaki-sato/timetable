<?php

namespace App\DTOs;

use App\Support\TableQueryOptions;

readonly class EquipmentFilterDTO
{
    public const int PER_PAGE = 50;

    public function __construct(
        public ?string $type = null,
        public ?string $keyword = null,
        public ?string $sort = null,
        public ?string $direction = null,
        public int $perPage = self::PER_PAGE,
    ) {}

    /**
     * リクエスト等の配列データからインスタンスを生成
     *
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $resolvedSort = TableQueryOptions::resolveSort(
            isset($data['sort']) && $data['sort'] !== '' ? (string) $data['sort'] : null,
            isset($data['direction']) && $data['direction'] !== '' ? (string) $data['direction'] : null,
            ['type', 'name', 'unit', 'storage_location_id', 'owner_staff_id'],
            'type',
            'asc',
        );

        return new self(
            type: ! empty($data['type']) ? (string) $data['type'] : null,
            keyword: ! empty($data['keyword']) ? trim((string) $data['keyword']) : null,
            sort: $resolvedSort['sort'],
            direction: $resolvedSort['direction'],
            perPage: self::PER_PAGE,
        );
    }
}
