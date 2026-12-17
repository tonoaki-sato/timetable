<?php

namespace App\Actions\Goza;

use App\Enums\BoothFacilityCategory;
use App\Enums\Goza\GozaApplicationStatus;
use App\Enums\Goza\GozaBoothCategory;
use App\Enums\Goza\GozaFoodHygieneType;
use App\Enums\Goza\GozaRentalItemRole;
use App\Enums\SiteMapType;
use App\Models\BoothFacilityMaster;
use App\Models\FestivalEdition;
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
        $editionId = $timetable->festival_edition_id;
        $dayNumber = $timetable->resolveEditionDayNumber();

        $foodItems = $editionId !== null
            ? BoothFacilityMaster::query()
                ->where('festival_edition_id', $editionId)
                ->forParticipationDayNumber($dayNumber)
                ->whereIn('category', BoothFacilityCategory::boothValues())
                ->whereHas('gozaBoothAssignment.gozaApplication', fn ($q) => $q->where('status', GozaApplicationStatus::Approved->value))
                ->with([
                    'area',
                    'vendor',
                    'gozaBoothAssignment.gozaApplication.lines',
                    'gozaBoothAssignment.gozaApplication.equipments.rentalItem.equipment',
                    'siteMapPlacements' => static function ($pq) use ($editionId): void {
                        $pq->whereHas('siteMap', static function ($sq) use ($editionId): void {
                            $sq->where('festival_edition_id', $editionId)
                                ->where('map_type', SiteMapType::BoothFacility->value);
                        })->orderBy('site_map_id')->orderBy('id');
                    },
                ])
                ->orderBy('id')
                ->get()
                ->sortBy(static fn (BoothFacilityMaster $m): array => [
                    $m->presenter()->primaryPlacementCode() ?? 'ZZZZ',
                    $m->id,
                ])
                ->values()
            : collect();

        $foodItems = $foodItems->filter(function (BoothFacilityMaster $item): bool {
            $app = $item->gozaBoothAssignment?->gozaApplication;
            if (! $app) {
                return false;
            }
            $category = $item->categoryEnum();
            if ($category !== null) {
                return in_array($category, [
                    BoothFacilityCategory::GozaOutdoorCooking,
                    BoothFacilityCategory::GozaCookedFood,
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
            ->map(function (BoothFacilityMaster $item) use ($includeSensitive): array {
                $app = $item->gozaBoothAssignment->gozaApplication;
                $rentedScreen = $app->equipments->contains(
                    fn ($eq): bool => (int) $eq->requested_qty > 0
                        && $eq->rentalItem?->item_role_enum === GozaRentalItemRole::Screen
                );
                $boothNeedsScreen = $item->categoryEnum() === BoothFacilityCategory::GozaOutdoorCooking
                    || ($item->category === null && (bool) $app->needs_three_side_screen);

                return [
                    'code' => $item->presenter()->primaryPlacementCode() ?? '—',
                    'area' => $item->area?->name ?? '通り',
                    'vendor_name' => $item->presenter()->displayName(),
                    'hygiene_label' => $app->food_hygiene_type_enum->label(),
                    'items_summary' => $app->items_summary ?: '—',
                    'cooking_notes' => $app->cooking_process_notes ?: '—',
                    'food_manager' => $includeSensitive
                        ? trim(($app->food_manager_name ?: '—').($app->food_manager_phone ? ' ('.$app->food_manager_phone.')' : ''))
                        : '非公開（要管理者権限）',
                    'handwash_status' => ((bool) $app->has_in_store_handwash)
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
