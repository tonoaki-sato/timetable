<?php

namespace App\DTOs\SiteMap;

use App\Enums\SiteMapType;

readonly class SiteMapFilterDTO
{
    public function __construct(
        public ?int $festivalEditionId = null,
        public ?string $mapType = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $editionId = isset($data['festival_edition_id']) && $data['festival_edition_id'] !== ''
            ? (int) $data['festival_edition_id']
            : null;
        if ($editionId !== null && $editionId <= 0) {
            $editionId = null;
        }

        $rawType = isset($data['map_type']) ? trim((string) $data['map_type']) : '';
        $mapType = $rawType !== '' && SiteMapType::tryFrom($rawType) !== null
            ? $rawType
            : null;

        return new self(
            festivalEditionId: $editionId,
            mapType: $mapType,
        );
    }
}
