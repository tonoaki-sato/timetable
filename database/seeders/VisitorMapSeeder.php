<?php

namespace Database\Seeders;

use App\Enums\VisitorMap\VisitorMapLayoutTemplate;
use App\Enums\VisitorMap\VisitorMapPaperSize;
use App\Enums\VisitorMap\VisitorMapStatus;
use App\Enums\VisitorMap\VisitorMapThemeStyle;
use App\Models\FestivalEdition;
use App\Models\Timetable;
use App\Models\User;
use App\Models\VisitorMap;
use App\Services\VisitorMapService;
use Illuminate\Database\Seeder;

class VisitorMapSeeder extends Seeder
{
    public function __construct(
        protected VisitorMapService $visitorMapService,
    ) {}

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (VisitorMap::query()->exists()) {
            return;
        }

        $edition2026 = FestivalEdition::query()->where('year', 2026)->first();
        if (! $edition2026 instanceof FestivalEdition) {
            return;
        }

        $timetableDay1 = Timetable::query()
            ->where('festival_edition_id', $edition2026->id)
            ->orderBy('target_date')
            ->first();

        $admin = User::query()->where('role', 'admin')->first();

        $this->visitorMapService->createMap([
            'festival_edition_id' => $edition2026->id,
            'source_timetable_id' => $timetableDay1?->id,
            'title' => '第34回 保土ケ谷宿場まつり 来場者ガイドマップ',
            'subtitle' => '2026年10月11日(日)・12日(月・祝) 11:00〜17:00（通行止め 10:00〜18:00）',
            'status' => VisitorMapStatus::Published->value,
            'layout_template' => VisitorMapLayoutTemplate::TwoSideSplit->value,
            'paper_size' => VisitorMapPaperSize::A3->value,
            'theme_style' => VisitorMapThemeStyle::ShukubaEdo->value,
            'theme_bg_color' => '#F9F2E2',
            'show_legend' => true,
            'footer_note' => '※天候等により内容は変更になる場合があります',
            'credit_text' => '主催：保土ケ谷宿場まつり実行委員会・保土ケ谷駅西口商店街',
        ], $admin);
    }
}
