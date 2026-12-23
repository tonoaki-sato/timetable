<?php

namespace Database\Seeders;

use App\Models\Section;
use App\Models\TaskGroup;
use Illuminate\Database\Seeder;

class TaskGroupSeeder extends Seeder
{
    /**
     * 初期タスクグループ（担当班マスターへの初期割当付き）を登録する。
     */
    public function run(): void
    {
        if (Section::count() === 0) {
            $this->call(SectionSeeder::class);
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

        $sectionsByName = Section::query()
            ->whereIn('name', $groupNames)
            ->get()
            ->keyBy('name');

        foreach ($groupNames as $index => $name) {
            /** @var Section|null $section */
            $section = $sectionsByName->get($name);

            TaskGroup::updateOrCreate(
                ['name' => $name],
                [
                    'section_id' => $section?->id,
                    'color' => $section?->color ?? 'slate',
                    'icon' => $section?->icon,
                    'description' => $section?->description,
                    'display_order' => $section?->display_order ?? (($index + 1) * 10),
                    'is_active' => true,
                ]
            );
        }
    }
}
