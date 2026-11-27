<?php

namespace Database\Seeders;

use App\Enums\Goza\FestivalEditionStatus;
use App\Models\FestivalEdition;
use Illuminate\Database\Seeder;

class FestivalEditionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        FestivalEdition::updateOrCreate(
            ['year' => 2026],
            [
                'edition_number' => 34,
                'name' => '第34回 保土ケ谷宿場まつり（2026）',
                'status' => FestivalEditionStatus::Completed->value,
                'notes' => '2026年10月11日〜12日開催',
            ]
        );

        FestivalEdition::updateOrCreate(
            ['year' => 2027],
            [
                'edition_number' => 35,
                'name' => '第35回 保土ケ谷宿場まつり（2027）',
                'status' => FestivalEditionStatus::Planning->value,
                'notes' => '2027年10月10日〜11日予定',
            ]
        );
    }
}
