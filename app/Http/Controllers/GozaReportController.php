<?php

namespace App\Http\Controllers;

use App\Actions\Goza\DownloadGozaEquipmentHandoverSheetPdfAction;
use App\Actions\Goza\DownloadGozaExtraBagSalesSheetPdfAction;
use App\Actions\Goza\DownloadGozaHealthCenterPdfAction;
use App\Actions\Goza\DownloadGozaPermitsPdfAction;
use App\Actions\Goza\DownloadGozaReceptionLedgerPdfAction;
use App\Actions\Goza\DownloadGozaSetupPatrolSheetPdfAction;
use App\Actions\Goza\ExportGozaReceptionLedgerCsvAction;
use App\Actions\Goza\ExportGozaSettlementCsvAction;
use App\Models\FestivalEdition;
use App\Models\GozaApplication;
use App\Models\Timetable;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class GozaReportController extends Controller
{
    public function __construct(
        protected DownloadGozaPermitsPdfAction $permitsPdfAction,
        protected DownloadGozaHealthCenterPdfAction $healthCenterPdfAction,
        protected DownloadGozaReceptionLedgerPdfAction $receptionLedgerPdfAction,
        protected DownloadGozaEquipmentHandoverSheetPdfAction $equipmentHandoverSheetPdfAction,
        protected DownloadGozaSetupPatrolSheetPdfAction $setupPatrolSheetPdfAction,
        protected DownloadGozaExtraBagSalesSheetPdfAction $extraBagSalesSheetPdfAction,
        protected ExportGozaReceptionLedgerCsvAction $receptionLedgerCsvAction,
        protected ExportGozaSettlementCsvAction $settlementCsvAction,
    ) {}

    public function permitsPdf(Timetable $timetable): Response
    {
        $this->authorize('viewAny', GozaApplication::class);

        return $this->permitsPdfAction->execute($timetable);
    }

    public function healthCenterPdf(Request $request, Timetable $timetable): Response
    {
        $this->authorize('viewAny', GozaApplication::class);
        $includeSensitive = $request->user()?->can('viewSensitive', GozaApplication::class) ?? false;

        return $this->healthCenterPdfAction->execute($timetable, $includeSensitive);
    }

    public function receptionLedgerPdf(Request $request, Timetable $timetable): Response
    {
        $this->authorize('viewAny', GozaApplication::class);
        $includeSensitive = $request->user()?->can('viewSensitive', GozaApplication::class) ?? false;

        return $this->receptionLedgerPdfAction->execute($timetable, $includeSensitive);
    }

    public function equipmentHandoverPdf(Request $request, Timetable $timetable): Response
    {
        $this->authorize('viewAny', GozaApplication::class);
        $includeSensitive = $request->user()?->can('viewSensitive', GozaApplication::class) ?? false;

        return $this->equipmentHandoverSheetPdfAction->execute($timetable, $includeSensitive);
    }

    public function setupPatrolPdf(Timetable $timetable): Response
    {
        $this->authorize('viewAny', GozaApplication::class);

        return $this->setupPatrolSheetPdfAction->execute($timetable);
    }

    public function extraBagSalesPdf(Timetable $timetable): Response
    {
        $this->authorize('viewAny', GozaApplication::class);

        return $this->extraBagSalesSheetPdfAction->execute($timetable);
    }

    public function receptionLedgerCsv(Request $request, Timetable $timetable): StreamedResponse
    {
        $this->authorize('viewAny', GozaApplication::class);
        $includeSensitive = $request->user()?->can('viewSensitive', GozaApplication::class) ?? false;

        return $this->receptionLedgerCsvAction->execute($timetable, $includeSensitive);
    }

    public function settlementCsv(Request $request): StreamedResponse
    {
        $this->authorize('viewAny', GozaApplication::class);

        $editionId = $request->integer('festival_edition_id');
        $edition = $editionId > 0
            ? FestivalEdition::findOrFail($editionId)
            : FestivalEdition::orderedDesc()->firstOrFail();

        return $this->settlementCsvAction->execute($edition);
    }
}
