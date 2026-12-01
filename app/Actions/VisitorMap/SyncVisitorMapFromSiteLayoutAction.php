<?php

namespace App\Actions\VisitorMap;

use App\Models\Timetable;
use App\Models\VisitorMap;
use App\Services\VisitorMap\VisitorMapSyncService;

class SyncVisitorMapFromSiteLayoutAction
{
    public function __construct(
        protected VisitorMapSyncService $syncService,
    ) {}

    /**
     * 差分マージ同期を実行し、反映件数を返す
     *
     * @param  list<string>|null  $selectedKeys
     */
    public function execute(
        VisitorMap $visitorMap,
        Timetable $timetable,
        ?array $selectedKeys = null,
        bool $protectManualEdits = true,
        bool $syncFacilities = true,
    ): int {
        return $this->syncService->applyDiff(
            visitorMap: $visitorMap,
            timetable: $timetable,
            selectedKeys: $selectedKeys,
            protectManualEdits: $protectManualEdits,
            syncFacilities: $syncFacilities,
        );
    }
}
