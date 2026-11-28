<?php

namespace App\Actions\Goza;

use App\Enums\BoothCategory;
use App\Enums\EquipmentCategory;
use App\Enums\Goza\GozaApplicationStatus;
use App\Enums\Goza\GozaBoothCategory;
use App\Enums\Goza\GozaFoodHygieneType;
use App\Enums\LayoutItemType;
use App\Models\FestivalEdition;
use App\Models\LayoutItem;
use App\Models\LayoutMap;
use App\Models\Timetable;
use App\Services\PdfService;
use Dompdf\Dompdf;
use Illuminate\Http\Response;

class DownloadGozaHealthCenterPdfAction
{
    public function __construct(
        protected PdfService $pdfService,
    ) {}

    public function execute(Timetable $timetable, bool $includeSensitive = false): Response
    {
        $viewData = $this->buildViewData($timetable, $includeSensitive);
        $filename = 'goza_health_center_'.($timetable->target_date?->format('Ymd') ?? $timetable->id).'.pdf';

        return $this->pdfService->download('pdf.goza_health_center', $viewData, $filename, 'landscape');
    }

    public function renderDompdf(Timetable $timetable, bool $includeSensitive = false): Dompdf
    {
        return $this->pdfService->renderDompdf(
            'pdf.goza_health_center',
            $this->buildViewData($timetable, $includeSensitive),
            'landscape'
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function buildViewData(Timetable $timetable, bool $includeSensitive = false): array
    {
        $timetable->loadMissing('festivalEdition');
        $mapIds = LayoutMap::query()->where('timetable_id', $timetable->id)->pluck('id');

        $foodItems = $mapIds->isEmpty()
            ? collect()
            : LayoutItem::query()
                ->whereIn('layout_map_id', $mapIds)
                ->where('item_type', LayoutItemType::Booth->value)
                ->whereHas('gozaApplication', fn ($q) => $q->where('status', GozaApplicationStatus::Approved->value))
                ->with(['area', 'vendor', 'gozaApplication.lines', 'gozaApplication.equipments.rentalItem.equipment'])
                ->orderBy('code')
                ->get()
                ->filter(function (LayoutItem $item): bool {
                    $app = $item->gozaApplication;
                    if (! $app) {
                        return false;
                    }
                    if ($item->category !== null && $item->category !== '') {
                        return in_array($item->category, [
                            BoothCategory::GozaOutdoorCooking->value,
                            BoothCategory::GozaCookedFood->value,
                        ], true);
                    }
                    if ($app->food_hygiene_type !== GozaFoodHygieneType::None->value) {
                        return true;
                    }

                    return $app->lines->contains(fn ($l): bool => in_array($l->booth_category, [
                        GozaBoothCategory::FoodPrepackaged->value,
                        GozaBoothCategory::FoodOnsiteCooking->value,
                    ], true));
                })
                ->map(function (LayoutItem $item) use ($includeSensitive): array {
                    $app = $item->gozaApplication;
                    $rentedScreen = $app->equipments->contains(
                        fn ($eq): bool => (int) $eq->requested_qty > 0
                            && $eq->rentalItem?->equipment?->category === EquipmentCategory::GozaScreen->value
                    );
                    $boothNeedsScreen = $item->category === BoothCategory::GozaOutdoorCooking->value
                        || (($item->category === null || $item->category === '') && (bool) $app->needs_three_side_screen);

                    return [
                        'code' => $item->code,
                        'area' => $item->area?->name ?? '通り',
                        'vendor_name' => $item->presenter()->displayName(),
                        'hygiene_label' => $app->food_hygiene_type_enum->label(),
                        'items_summary' => $app->items_summary ?: '—',
                        'cooking_notes' => $app->cooking_process_notes ?: '—',
                        'food_manager' => $includeSensitive
                            ? trim(($app->food_manager_name ?: '—').($app->food_manager_phone ? ' ('.$app->food_manager_phone.')' : ''))
                            : '非公開（要管理者権限）',
                        'handwash_status' => ((bool) $item->has_in_store_handwash || (bool) $app->has_in_store_handwash)
                            ? '店内手洗い設備使用'
                            : '会場手洗い設備(20m圏内)',
                        'screen_status' => $app->brings_own_screen
                            ? '自前持参'
                            : ($rentedScreen ? '委員会三方幕貸出' : ($boothNeedsScreen ? '要三方幕確認' : '不要')),
                    ];
                })
                ->values()
                ->all();

        return [
            'timetable' => $timetable,
            'edition' => $timetable->festivalEdition ?? FestivalEdition::orderedDesc()->first(),
            'foodItems' => $foodItems,
            'generatedAt' => now()->format('Y年m月d日 H:i'),
        ];
    }
}
