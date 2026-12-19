<?php

namespace App\DTOs\Goza;

use App\Enums\Goza\GozaApplicationStatus;
use App\Enums\Goza\GozaMemberType;
use App\Support\TableQueryOptions;

readonly class GozaRosterFilterDTO
{
    public const string STATUS_ALL = 'all';

    /**
     * @var list<string>
     */
    public const array ALLOWED_SORTS = [
        'application_code',
        'vendor_name',
        'member_type',
        'booth_name',
        'total_booth_units',
        'booth_fee_subtotal',
        'rental_fee_subtotal',
        'total_fee',
    ];

    public function __construct(
        public ?int $festivalEditionId = null,
        public string $status = GozaApplicationStatus::Approved->value,
        public ?string $memberType = null,
        public ?string $search = null,
        public string $sort = 'application_code',
        public string $direction = 'asc',
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $festivalEditionId = isset($data['festival_edition_id']) && $data['festival_edition_id'] !== '' && is_numeric($data['festival_edition_id'])
            ? (int) $data['festival_edition_id']
            : null;

        $rawStatus = isset($data['status']) ? trim((string) $data['status']) : '';
        if ($rawStatus === '') {
            $status = GozaApplicationStatus::Approved->value;
        } elseif ($rawStatus === self::STATUS_ALL) {
            $status = self::STATUS_ALL;
        } elseif (in_array($rawStatus, GozaApplicationStatus::values(), true)) {
            $status = $rawStatus;
        } else {
            $status = GozaApplicationStatus::Approved->value;
        }

        $rawMemberType = isset($data['member_type']) ? trim((string) $data['member_type']) : '';
        $memberType = in_array($rawMemberType, GozaMemberType::values(), true)
            ? $rawMemberType
            : null;

        $rawSearch = isset($data['search']) ? trim((string) $data['search']) : '';
        $search = $rawSearch !== '' ? $rawSearch : null;

        $resolved = TableQueryOptions::resolveSort(
            isset($data['sort']) && $data['sort'] !== '' ? (string) $data['sort'] : null,
            isset($data['direction']) && $data['direction'] !== '' ? (string) $data['direction'] : null,
            self::ALLOWED_SORTS,
            'application_code',
            'asc',
        );

        return new self(
            festivalEditionId: $festivalEditionId,
            status: $status,
            memberType: $memberType,
            search: $search,
            sort: $resolved['sort'],
            direction: $resolved['direction'],
        );
    }

    /**
     * @return array<string, int|string>
     */
    public function toQueryArray(): array
    {
        $query = [];

        if ($this->festivalEditionId !== null) {
            $query['festival_edition_id'] = $this->festivalEditionId;
        }

        $query['status'] = $this->status;

        if ($this->memberType !== null) {
            $query['member_type'] = $this->memberType;
        }

        if ($this->search !== null) {
            $query['search'] = $this->search;
        }

        if ($this->sort !== 'application_code' || $this->direction !== 'asc') {
            $query['sort'] = $this->sort;
            $query['direction'] = $this->direction;
        }

        return $query;
    }

    public function statusLabel(): string
    {
        if ($this->status === self::STATUS_ALL) {
            return 'すべて';
        }

        return GozaApplicationStatus::tryFrom($this->status)?->label() ?? $this->status;
    }
}
