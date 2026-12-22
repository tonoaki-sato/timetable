<?php

namespace Database\Seeders;

use App\Models\Lane;
use App\Models\TaskGroup;
use Illuminate\Database\Seeder;

class TaskGroupSeeder extends Seeder
{
    /**
     * 初期タスクグループ（担当班マスターへの初期割当付き）を登録する。
     */
    public function run(): void
    {
        if (Lane::count() === 0) {
            $this->call(LaneSeeder::class);
        }

        $groupNames = [
            'カラーコーン',
            '給水設備',
            '衛生',
            '巡回',
            'キッズ村',
            'ちょうちん',
            'ござ市',
            '本陣',
            '道路清掃',
            'ステカン',
            '直営店',
            '税務署ステージ',
            '宿場くん/宿場ちゃん',
            'S&S',
            '企業ブース',
        ];

        $lanesByName = Lane::query()
            ->whereIn('name', $groupNames)
            ->get()
            ->keyBy('name');

        foreach ($groupNames as $index => $name) {
            /** @var Lane|null $lane */
            $lane = $lanesByName->get($name);

            TaskGroup::updateOrCreate(
                ['name' => $name],
                [
                    'lane_id' => $lane?->id,
                    'color' => $lane?->color ?? 'slate',
                    'icon' => $lane?->icon,
                    'description' => $lane?->description,
                    'display_order' => $lane?->display_order ?? (($index + 1) * 10),
                    'is_active' => true,
                ]
            );
        }
    }
}
