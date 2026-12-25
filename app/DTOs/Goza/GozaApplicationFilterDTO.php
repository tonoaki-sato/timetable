<?php

namespace App\DTOs\Goza;

use App\Support\TableQueryOptions;

readonly class GozaApplicationFilterDTO
{
    public function __construct(
        public ?int $festivalEditionId = null,
        public ?string $source = null,
        public ?string $memberType = null,
        public ?string $boothCategory = null,
        public ?string $status = null,
        public ?string $confirmed = null,
        public ?string $notificationStatus = null,
        public bool $watchlistedOnly = false,
        public ?string $search = null,
        public ?string $sort = null,
        public ?string $direction = null,
        public int $perPage = 20,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            festivalEditionId: isset($data['festival_edition_id']) && $data['festival_edition_id'] !== '' ? (int) $data['festival_edition_id'] : null,
            source: isset($data['source']) && $data['source'] !== '' ? (string) $data['source'] : null,
            memberType: isset($data['member_type']) && $data['member_type'] !== '' ? (string) $data['member_type'] : null,
            boothCategory: isset($data['booth_category']) && $data['booth_category'] !== '' ? (string) $data['booth_category'] : null,
            status: isset($data['status']) && $data['status'] !== '' ? (string) $data['status'] : null,
            confirmed: isset($data['confirmed']) && $data['confirmed'] !== '' ? (string) $data['confirmed'] : null,
            notificationStatus: isset($data['notification_status']) && $data['notification_status'] !== '' ? (string) $data['notification_status'] : null,
            watchlistedOnly: ! empty($data['watchlisted']),
            search: isset($data['search']) && $data['search'] !== '' ? trim((string) $data['search']) : null,
            sort: isset($data['sort']) && $data['sort'] !== '' ? (string) $data['sort'] : null,
            direction: isset($data['direction']) && $data['direction'] !== '' ? (string) $data['direction'] : null,
            perPage: TableQueryOptions::resolvePerPage($data['per_page'] ?? null, 20, [20, 50, 100]),
        );
    }
}
