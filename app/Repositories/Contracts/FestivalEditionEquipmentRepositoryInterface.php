<?php

namespace App\Repositories\Contracts;

use App\Models\FestivalEdition;
use App\Models\FestivalEditionEquipment;
use Illuminate\Database\Eloquent\Collection;

interface FestivalEditionEquipmentRepositoryInterface
{
    /**
     * 指定開催回次の年次機材データを equipment_id をキーとするコレクションで取得
     *
     * @return Collection<int, FestivalEditionEquipment>
     */
    public function getMapByEquipmentId(FestivalEdition $edition): Collection;

    /**
     * 指定開催回次×機材の年次データを作成または更新
     *
     * @param  array<string, mixed>  $attributes
     */
    public function upsertForEdition(FestivalEdition $edition, int $equipmentId, array $attributes): FestivalEditionEquipment;

    /**
     * 年次機材データが登録されている他の開催回次一覧を取得（コピー元候補）
     *
     * @return Collection<int, FestivalEdition>
     */
    public function getCloneSourceEditions(int $excludeEditionId): Collection;
}
