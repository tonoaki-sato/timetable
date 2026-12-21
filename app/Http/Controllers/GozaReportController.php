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
use App\Services\WorkspaceContextService;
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
        protected WorkspaceContextService $workspaceContext,
    ) {}

    public function permitsPdf(Request $request): Response
    {
        $this->authorize('viewAny', GozaApplication::class);

        return $this->permitsPdfAction->execute($this->resolveEditionOrFail($request));
    }

    public function healthCenterPdf(Request $request): Response
    {
        $this->authorize('viewAny', GozaApplication::class);
        $includeSensitive = $request->user()?->can('viewSensitive', GozaApplication::class) ?? false;

        return $this->healthCenterPdfAction->execute($this->resolveEditionOrFail($request), $includeSensitive);
    }

    public function receptionLedgerPdf(Request $request): Response
    {
        $this->authorize('viewAny', GozaApplication::class);
        $includeSensitive = $request->user()?->can('viewSensitive', GozaApplication::class) ?? false;

        return $this->receptionLedgerPdfAction->execute($this->resolveEditionOrFail($request), $includeSensitive);
    }

    public function equipmentHandoverPdf(Request $request): Response
    {
        $this->authorize('viewAny', GozaApplication::class);
        $includeSensitive = $request->user()?->can('viewSensitive', GozaApplication::class) ?? false;

        return $this->equipmentHandoverSheetPdfAction->execute($this->resolveEditionOrFail($request), $includeSensitive);
    }

    public function setupPatrolPdf(Request $request): Response
    {
        $this->authorize('viewAny', GozaApplication::class);

        return $this->setupPatrolSheetPdfAction->execute($this->resolveEditionOrFail($request));
    }

    public function extraBagSalesPdf(Request $request): Response
    {
        $this->authorize('viewAny', GozaApplication::class);

        return $this->extraBagSalesSheetPdfAction->execute($this->resolveEditionOrFail($request));
    }

    public function receptionLedgerCsv(Request $request): StreamedResponse
    {
        $this->authorize('viewAny', GozaApplication::class);
        $includeSensitive = $request->user()?->can('viewSensitive', GozaApplication::class) ?? false;

        return $this->receptionLedgerCsvAction->execute($this->resolveEditionOrFail($request), $includeSensitive);
    }

    public function settlementCsv(Request $request): StreamedResponse
    {
        $this->authorize('viewAny', GozaApplication::class);

        return $this->settlementCsvAction->execute($this->resolveEditionOrFail($request));
    }

    protected function resolveEditionOrFail(Request $request): FestivalEdition
    {
        $editionId = $request->integer('festival_edition_id');
        if ($editionId > 0) {
            return FestivalEdition::findOrFail($editionId);
        }

        return $this->workspaceContext->getSelectedEdition($request)
            ?? FestivalEdition::orderedDesc()->firstOrFail();
    }
}
