<?php

namespace App\Services;

use App\Actions\Equipment\DownloadEquipmentRequirementsPdfAction;
use App\Actions\Goza\DownloadGozaApplicationsPdfAction;
use App\Actions\Goza\DownloadGozaEquipmentHandoverSheetPdfAction;
use App\Actions\Goza\DownloadGozaExtraBagSalesSheetPdfAction;
use App\Actions\Goza\DownloadGozaHealthCenterPdfAction;
use App\Actions\Goza\DownloadGozaPermitsPdfAction;
use App\Actions\Goza\DownloadGozaReceptionLedgerPdfAction;
use App\Actions\Goza\DownloadGozaRosterPdfAction;
use App\Actions\Goza\DownloadGozaSetupPatrolSheetPdfAction;
use App\Actions\Organization\DownloadOrganizationPdfAction;
use App\Actions\Organization\DownloadOrganizationStaffListPdfAction;
use App\Actions\Rental\DownloadRentalBreakdownPdfAction;
use App\Actions\Rental\DownloadRentalOrderPdfAction;
use App\Actions\Schedule\DownloadSchedulesPdfAction;
use App\Actions\Section\DownloadSectionRollCallPdfAction;
use App\Actions\Section\DownloadSectionsPdfAction;
use App\Actions\SiteMap\DownloadSiteMapPdfAction;
use App\Actions\Staff\DownloadStaffCardsPdfAction;
use App\Actions\Staff\DownloadStaffListPdfAction;
use App\Actions\Timetable\DownloadTimetableAssignmentsPdfAction;
use App\Actions\Timetable\DownloadTimetableMatrixPdfAction;
use App\Actions\VisitorMap\DownloadVisitorMapPdfAction;
use App\DTOs\Goza\GozaApplicationFilterDTO;
use App\DTOs\Goza\GozaRosterFilterDTO;
use App\DTOs\PdfReport\PdfBinaryResultDTO;
use App\Enums\PdfReportKey;
use App\Models\FestivalEdition;
use App\Models\SiteMap;
use App\Models\Timetable;
use App\Models\VisitorMap;
use App\Repositories\Contracts\SiteMapRepositoryInterface;
use App\Repositories\Contracts\TimetableRepositoryInterface;
use App\Repositories\Contracts\VisitorMapRepositoryInterface;
use Carbon\Carbon;
use Illuminate\Contracts\Container\Container;
use Illuminate\Http\Response;
use InvalidArgumentException;
use RuntimeException;

class PdfReportGeneratorService
{
    public function __construct(
        protected Container $container,
        protected TimetableRepositoryInterface $timetableRepository,
        protected SiteMapRepositoryInterface $siteMapRepository,
        protected VisitorMapRepositoryInterface $visitorMapRepository,
    ) {}

    /**
     * 指定帳票のPDFバイナリを必要な Action のみ遅延解決して生成する
     *
     * @param  array<string, mixed>  $options
     */
    public function generate(
        PdfReportKey $key,
        FestivalEdition $edition,
        ?int $targetId = null,
        array $options = [],
        bool $includeSensitive = false,
    ): PdfBinaryResultDTO {
        $effectiveSensitive = $key->alwaysContainsSensitive() || ($key->supportsSensitiveFlag() && $includeSensitive);
        $staffScope = ($options['staff_scope'] ?? 'edition') === 'all' ? 'all' : 'edition';
        $targetDate = $this->parseTargetDate($options['target_date'] ?? null);
        $timeSlotMode = ($options['time_slot_mode'] ?? 'grouped') === 'expanded' ? 'expanded' : 'grouped';
        $targetLabel = null;
        $recordedOptions = [];

        switch ($key) {
            case PdfReportKey::Schedules:
                $year = (int) $edition->year;
                $recordedOptions = ['year' => $year, 'tab' => 'all'];
                $response = $this->resolve(DownloadSchedulesPdfAction::class)->execute(tab: 'all', year: $year);
                [$binary, $filename] = $this->extractFromResponse($response, "schedules_{$year}.pdf");
                break;

            case PdfReportKey::OrganizationChart:
                $response = $this->resolve(DownloadOrganizationPdfAction::class)->execute();
                [$binary, $filename] = $this->extractFromResponse($response, 'organization_chart.pdf');
                break;

            case PdfReportKey::OrganizationStaffList:
                $response = $this->resolve(DownloadOrganizationStaffListPdfAction::class)->execute();
                [$binary, $filename] = $this->extractFromResponse($response, 'organization_staff_list.pdf');
                break;

            case PdfReportKey::StaffList:
                $editionId = $staffScope === 'edition' ? $edition->id : null;
                $recordedOptions = ['staff_scope' => $staffScope];
                $response = $this->resolve(DownloadStaffListPdfAction::class)->execute(festivalEditionId: $editionId);
                [$binary, $filename] = $this->extractFromResponse($response, "staff_list_{$edition->year}.pdf");
                break;

            case PdfReportKey::StaffCards:
                $editionId = $staffScope === 'edition' ? $edition->id : null;
                $recordedOptions = ['staff_scope' => $staffScope];
                $response = $this->resolve(DownloadStaffCardsPdfAction::class)->executeForCriteria(null, $editionId);
                [$binary, $filename] = $this->extractFromResponse($response, "staff_cards_{$edition->year}.pdf");
                break;

            case PdfReportKey::TimetableMatrix:
                $timetable = $this->resolveEditionTimetable($edition, $targetId);
                $targetLabel = $timetable->name;
                $recordedOptions = ['time_slot_mode' => $timeSlotMode];
                $response = $this->resolve(DownloadTimetableMatrixPdfAction::class)->execute($timetable, timeSlotMode: $timeSlotMode);
                [$binary, $filename] = $this->extractFromResponse($response, "timetable_matrix_{$timetable->id}.pdf");
                break;

            case PdfReportKey::Sections:
                $response = $this->resolve(DownloadSectionsPdfAction::class)->execute($edition);
                [$binary, $filename] = $this->extractFromResponse($response, "sections_{$edition->year}.pdf");
                break;

            case PdfReportKey::TimetableAssignments:
                if ($targetDate !== null) {
                    $recordedOptions = ['target_date' => $targetDate->toDateString()];
                }
                $response = $this->resolve(DownloadTimetableAssignmentsPdfAction::class)->execute($edition, $targetDate);
                [$binary, $filename] = $this->extractFromResponse($response, "timetable_assignments_{$edition->year}.pdf");
                break;

            case PdfReportKey::SectionRollCall:
                if ($targetDate !== null) {
                    $recordedOptions = ['target_date' => $targetDate->toDateString()];
                }
                $response = $this->resolve(DownloadSectionRollCallPdfAction::class)->executeForEdition($edition, $targetDate);
                [$binary, $filename] = $this->extractFromResponse($response, "roll_call_{$edition->year}.pdf");
                break;

            case PdfReportKey::EquipmentRequirements:
                $response = $this->resolve(DownloadEquipmentRequirementsPdfAction::class)->execute($edition);
                [$binary, $filename] = $this->extractFromResponse($response, "equipment_requirements_{$edition->year}.pdf");
                break;

            case PdfReportKey::RentalOrder:
                $response = $this->resolve(DownloadRentalOrderPdfAction::class)->execute($edition);
                [$binary, $filename] = $this->extractFromResponse($response, "rental_order_{$edition->year}.pdf");
                break;

            case PdfReportKey::RentalOrderBreakdown:
                $response = $this->resolve(DownloadRentalBreakdownPdfAction::class)->execute($edition);
                [$binary, $filename] = $this->extractFromResponse($response, "rental_breakdown_{$edition->year}.pdf");
                break;

            case PdfReportKey::GozaApplications:
                $filter = new GozaApplicationFilterDTO(festivalEditionId: $edition->id);
                $response = $this->resolve(DownloadGozaApplicationsPdfAction::class)->execute($filter, $effectiveSensitive);
                [$binary, $filename] = $this->extractFromResponse($response, "goza_applications_{$edition->year}.pdf");
                break;

            case PdfReportKey::GozaRoster:
                $filter = new GozaRosterFilterDTO(festivalEditionId: $edition->id);
                $response = $this->resolve(DownloadGozaRosterPdfAction::class)->execute($filter, $effectiveSensitive);
                [$binary, $filename] = $this->extractFromResponse($response, "goza_roster_{$edition->year}.pdf");
                break;

            case PdfReportKey::GozaPermits:
                $response = $this->resolve(DownloadGozaPermitsPdfAction::class)->execute($edition);
                [$binary, $filename] = $this->extractFromResponse($response, "goza_permits_{$edition->year}.pdf");
                break;

            case PdfReportKey::GozaHealthCenter:
                $response = $this->resolve(DownloadGozaHealthCenterPdfAction::class)->execute($edition, $effectiveSensitive);
                [$binary, $filename] = $this->extractFromResponse($response, "goza_health_center_{$edition->year}.pdf");
                break;

            case PdfReportKey::GozaReceptionLedger:
                $response = $this->resolve(DownloadGozaReceptionLedgerPdfAction::class)->execute($edition, $effectiveSensitive);
                [$binary, $filename] = $this->extractFromResponse($response, "goza_reception_ledger_{$edition->year}.pdf");
                break;

            case PdfReportKey::GozaEquipmentHandover:
                $response = $this->resolve(DownloadGozaEquipmentHandoverSheetPdfAction::class)->execute($edition, $effectiveSensitive);
                [$binary, $filename] = $this->extractFromResponse($response, "goza_equipment_handover_{$edition->year}.pdf");
                break;

            case PdfReportKey::GozaSetupPatrol:
                $response = $this->resolve(DownloadGozaSetupPatrolSheetPdfAction::class)->execute($edition);
                [$binary, $filename] = $this->extractFromResponse($response, "goza_setup_patrol_{$edition->year}.pdf");
                break;

            case PdfReportKey::GozaExtraBagSales:
                $response = $this->resolve(DownloadGozaExtraBagSalesSheetPdfAction::class)->execute($edition);
                [$binary, $filename] = $this->extractFromResponse($response, "goza_extra_bag_sales_{$edition->year}.pdf");
                break;

            case PdfReportKey::SiteMap:
                $siteMap = $this->resolveEditionSiteMap($edition, $targetId);
                $targetLabel = $siteMap->title;
                $mapOptions = [
                    'enhanced' => true,
                    'show_booths' => false,
                    'show_eq_badges' => true,
                ];
                $response = $this->resolve(DownloadSiteMapPdfAction::class)->execute($siteMap, $mapOptions);
                [$binary, $filename] = $this->extractFromResponse($response, "site_map_{$siteMap->id}.pdf");
                break;

            case PdfReportKey::VisitorMap:
                $visitorMap = $this->resolveEditionVisitorMap($edition, $targetId);
                $targetLabel = $visitorMap->title;
                $result = $this->resolve(DownloadVisitorMapPdfAction::class)->execute($visitorMap);
                $binary = $result['binary'];
                $filename = $result['filename'];
                break;
        }

        if (! str_starts_with($binary, '%PDF-')) {
            throw new RuntimeException("PDFバイナリの生成検証に失敗しました: {$key->label()}");
        }

        return new PdfBinaryResultDTO(
            binary: $binary,
            filename: $filename,
            reportTitle: $key->label(),
            containsSensitive: $effectiveSensitive,
            targetLabel: $targetLabel,
            generationOptions: $recordedOptions,
        );
    }

    /**
     * @template T of object
     *
     * @param  class-string<T>  $actionClass
     * @return T
     */
    private function resolve(string $actionClass): object
    {
        return $this->container->make($actionClass);
    }

    private function resolveEditionTimetable(FestivalEdition $edition, ?int $targetId): Timetable
    {
        if ($targetId === null || $targetId <= 0) {
            throw new InvalidArgumentException('進行表マトリクスは対象運行日の指定が必須です。');
        }

        $timetable = $this->timetableRepository->findById($targetId);

        if ($timetable === null || (int) $timetable->festival_edition_id !== (int) $edition->id) {
            throw new InvalidArgumentException('指定された運行日はこの開催回次に属していません。');
        }

        return $timetable;
    }

    private function resolveEditionSiteMap(FestivalEdition $edition, ?int $targetId): SiteMap
    {
        if ($targetId === null || $targetId <= 0) {
            throw new InvalidArgumentException('白地図図面PDFは対象図面の指定が必須です。');
        }

        $siteMap = $this->siteMapRepository->findWithRelations($targetId);

        if ($siteMap === null || (int) $siteMap->festival_edition_id !== (int) $edition->id) {
            throw new InvalidArgumentException('指定された白地図はこの開催回次に属していません。');
        }

        return $siteMap;
    }

    private function resolveEditionVisitorMap(FestivalEdition $edition, ?int $targetId): VisitorMap
    {
        if ($targetId === null || $targetId <= 0) {
            throw new InvalidArgumentException('来場者向けマップPDFは対象マップの指定が必須です。');
        }

        $visitorMap = $this->visitorMapRepository->findById($targetId);

        if ($visitorMap === null || (int) $visitorMap->festival_edition_id !== (int) $edition->id) {
            throw new InvalidArgumentException('指定された来場者マップはこの開催回次に属していません。');
        }

        return $visitorMap;
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function extractFromResponse(Response $response, string $fallbackFilename): array
    {
        $binary = (string) $response->getContent();
        $disposition = (string) $response->headers->get('Content-Disposition', '');
        $filename = $fallbackFilename;

        if (preg_match('/filename\*=UTF-8\'\'([^;]+)/i', $disposition, $matches) === 1) {
            $decoded = rawurldecode(trim($matches[1], " \t\n\r\0\x0B\"'"));
            if ($decoded !== '') {
                $filename = $decoded;
            }
        } elseif (preg_match('/filename="([^"]+)"/i', $disposition, $matches) === 1) {
            $filename = $matches[1];
        } elseif (preg_match('/filename=([^;]+)/i', $disposition, $matches) === 1) {
            $trimmed = trim($matches[1], " \t\n\r\0\x0B\"'");
            if ($trimmed !== '') {
                $filename = $trimmed;
            }
        }

        return [$binary, $filename];
    }

    private function parseTargetDate(mixed $raw): ?Carbon
    {
        if (! is_string($raw) || trim($raw) === '' || $raw === 'all') {
            return null;
        }

        return Carbon::parse($raw)->startOfDay();
    }
}
