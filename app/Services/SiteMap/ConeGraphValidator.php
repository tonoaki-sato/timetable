<?php

namespace App\Services\SiteMap;

use App\Models\SiteMapConeBar;
use Illuminate\Support\Collection;

class ConeGraphValidator
{
    /**
     * 連結バー集合から2本のコーンが既に接続されているかをBFSで判定（閉路防止）
     *
     * @param  Collection<int, SiteMapConeBar>  $bars
     */
    public function areConnected(Collection $bars, int $startId, int $targetId): bool
    {
        $adj = [];
        foreach ($bars as $bar) {
            $adj[$bar->start_cone_id][] = $bar->end_cone_id;
            $adj[$bar->end_cone_id][] = $bar->start_cone_id;
        }

        if (! isset($adj[$startId])) {
            return false;
        }

        $visited = [$startId => true];
        $queue = [$startId];

        while ($queue !== []) {
            $curr = array_shift($queue);
            if ($curr === $targetId) {
                return true;
            }
            foreach ($adj[$curr] ?? [] as $next) {
                if (! isset($visited[$next])) {
                    $visited[$next] = true;
                    $queue[] = $next;
                }
            }
        }

        return false;
    }
}
