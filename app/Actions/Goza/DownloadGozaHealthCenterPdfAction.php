<?php

namespace App\Actions\Goza;

use App\Enums\Goza\GozaApplicationStatus;
use App\Enums\Goza\GozaBoothCategory;
use App\Enums\Goza\GozaFoodHygieneType;
use App\Enums\Goza\GozaRentalItemRole;
use App\Models\BoothFacilityMaster;
use App\Models\FestivalEdition;
use App\Models\GozaApplication;
use App\Models\Timetable;
use App\Services\GozaCheckinService;
use App\Services\PdfService;
use Dompdf\Dompdf;
use Illuminate\Http\Response;

class DownloadGozaHealthCenterPdfAction
{
    public function __construct(
        protected PdfService $pdfService,
        protected GozaCheckinService $checkinService,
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

        $foodItems = [];
        if ($editionId !== null) {
            $applications = GozaApplication::query()
                ->where('festival_edition_id', $editionId)
                ->where('status', GozaApplicationStatus::Approved->value)
                ->with(['vendor', 'lines', 'equipments.rentalItem'])
                ->orderBy('application_code')
                ->get();

            $boothMastersByVendor = $this->checkinService->resolveBoothMastersByVendorForDay((int) $editionId, $dayNumber);

            $rows = [];
            foreach ($applications as $app) {
                $isFood = $app->food_hygiene_type !== GozaFoodHygieneType::None->value
                    || $app->lines->contains(fn ($l): bool => in_array($l->booth_category, [
                        GozaBoothCategory::FoodPrepackaged->value,
                        GozaBoothCategory::FoodOnsiteCooking->value,
                    ], true));

                if (! $isFood) {
                    continue;
                }

                $vendorBooths = $app->vendor_id !== null
                    ? ($boothMastersByVendor->get($app->vendor_id) ?? collect())
                    : collect();
                /** @var BoothFacilityMaster|null $primary */
                $primary = $vendorBooths->first();

                $codes = $vendorBooths
                    ->map(static fn (BoothFacilityMaster $m): ?string => $m->presenter()->primaryPlacementCode())
                    ->filter()
                    ->values()
                    ->all();
                $primaryCode = $codes[0] ?? null;

                $rentedScreen = $app->equipments->contains(
                    fn ($eq): bool => (int) $eq->requested_qty > 0
                        && $eq->rentalItem?->item_role_enum === GozaRentalItemRole::Screen
                );
                $boothNeedsScreen = (bool) $app->needs_three_side_screen
                    || $app->lines->contains('booth_category', GozaBoothCategory::FoodOnsiteCooking->value);

                $rows[] = [
                    'sort_code' => $primaryCode ?? 'ZZZZ',
                    'app_code' => $app->application_code,
                    'code' => $codes !== [] ? implode(', ', $codes) : '—',
                    'area' => $primary?->area?->name ?? '通り',
                    'vendor_name' => $app->vendor?->name ?? '(名称未設定)',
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
            }

            usort($rows, static function (array $a, array $b): int {
                return strcmp($a['sort_code'], $b['sort_code'])
                    ?: strcmp($a['app_code'], $b['app_code']);
            });

            $foodItems = array_map(static function (array $row): array {
                unset($row['sort_code'], $row['app_code']);

                return $row;
            }, $rows);
        }

        return [
            'timetable' => $timetable,
            'edition' => $timetable->festivalEdition ?? FestivalEdition::orderedDesc()->first(),
            'foodItems' => $foodItems,
            'generatedAt' => now()->format('Y年m月d日 H:i'),
        ];
    }
}
