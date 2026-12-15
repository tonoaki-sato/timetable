<?php

namespace App\DTOs\SiteMap;

use App\Enums\SiteMapType;
use App\Models\SiteBaseMap;
use App\Models\SiteMap;

readonly class SiteMapEditorContextDTO
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        public SiteMap $siteMap,
        public SiteBaseMap $siteBaseMap,
        public SiteMapType $mapType,
        public array $payload,
    ) {}
}
