<?php

namespace App\Actions\Goza;

use App\Enums\Goza\GozaApplicationStatus;
use App\Enums\Goza\GozaBoothCategory;
use App\Enums\Goza\GozaFoodHygieneType;
use App\Enums\Goza\GozaItemRole;
use App\Models\BoothFacilityMaster;
use App\Models\FestivalEdition;
use App\Models\GozaApplication;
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

    public function execute(FestivalEdition $edition, bool $includeSensitive = false): Response
    {
        $viewData = $this->buildViewData($edition, $includeSensitive);
        $filename = 'goza_health_center_'.$edition->year.'.pdf';

        return $this->pdfService->download('pdf.goza_health_center', $viewData, $filename, 'landscape');
    }

    public function renderDompdf(FestivalEdition $edition, bool $includeSensitive = false): Dompdf
    {
        return $this->pdfService->renderDompdf(
            'pdf.goza_health_center',
            $this->buildViewData($edition, $includeSensitive),
            'landscape'
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function buildViewData(FestivalEdition $edition, bool $includeSensitive = false): array
    {
        $periodLabel = $this->checkinService->resolvePeriodLabel($edition);

        $applications = GozaApplication::query()
            ->where('festival_edition_id', $edition->id)
            ->where('status', GozaApplicationStatus::Approved->value)
            ->with(['vendor', 'hygieneProfile', 'lines', 'equipments.rentalItem'])
            ->orderBy('application_code')
            ->get();

        $boothMastersByVendor = $this->checkinService->resolveBoothMastersByVendorForEdition((int) $edition->id);

        $rows = [];
        foreach ($applications as $app) {
            $hygiene = $app->hygieneProfile;
            $isFood = ($hygiene?->food_hygiene_type ?? GozaFoodHygieneType::None->value) !== GozaFoodHygieneType::None->value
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
            $participationDay = $this->checkinService->resolveParticipationDay($vendorBooths);

            $codes = $vendorBooths
                ->map(static fn (BoothFacilityMaster $m): ?string => $m->presenter()->primaryPlacementCode())
                ->filter()
                ->unique()
                ->values()
                ->all();
            $primaryCode = $codes[0] ?? null;

            $rentedScreen = $app->equipments->contains(
                fn ($eq): bool => (int) $eq->requested_qty > 0
                    && $eq->rentalItem?->item_role_enum === GozaItemRole::Screen
            );
            $boothNeedsScreen = (bool) ($hygiene?->needs_three_side_screen ?? false)
                || $app->lines->contains('booth_category', GozaBoothCategory::FoodOnsiteCooking->value);

            $rows[] = [
                'sort_code' => $primaryCode ?? 'ZZZZ',
                'app_code' => $app->application_code,
                'code' => $codes !== [] ? implode(', ', $codes) : '—',
                'participation_label' => $participationDay->shortLabel(),
                'area' => $primary?->area?->name ?? '通り',
                'vendor_name' => $app->vendor?->name ?? '(名称未設定)',
                'hygiene_label' => ($hygiene?->food_hygiene_type_enum ?? GozaFoodHygieneType::None)->label(),
                'items_summary' => $app->items_summary ?: '—',
                'cooking_notes' => $hygiene?->cooking_process_notes ?: '—',
                'food_manager' => $includeSensitive
                    ? trim(($hygiene?->food_manager_name ?: '—').($hygiene?->food_manager_phone ? ' ('.$hygiene->food_manager_phone.')' : ''))
                    : '非公開（要管理者権限）',
                'handwash_status' => ((bool) ($hygiene?->has_in_store_handwash ?? false))
                    ? '店内手洗い設備使用'
                    : '会場手洗い設備(20m圏内)',
                'screen_status' => ($hygiene?->brings_own_screen ?? false)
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

        return [
            'edition' => $edition,
            'periodLabel' => $periodLabel,
            'foodItems' => $foodItems,
            'generatedAt' => now()->format('Y年m月d日 H:i'),
        ];
    }
}
