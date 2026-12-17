<?php

namespace App\Actions\VisitorMap;

use App\Models\VisitorMap;
use App\Services\VisitorMap\VisitorMapSyncService;

class SyncVisitorMapFromBoothFacilityMastersAction
{
    public function __construct(
        protected VisitorMapSyncService $syncService,
    ) {}

    /**
     * 開催年次のブース・設備マスターおよび会場図面配置の差分を来場者マップへ同期反映
     *
     * @param  list<string>|null  $selectedKeys
     */
    public function execute(
        VisitorMap $visitorMap,
        ?array $selectedKeys = null,
        bool $protectManualEdits = true,
        bool $syncFacilities = true,
    ): int {
        return $this->syncService->applyDiff(
            visitorMap: $visitorMap,
            selectedKeys: $selectedKeys,
            protectManualEdits: $protectManualEdits,
            syncFacilities: $syncFacilities,
        );
    }
}
