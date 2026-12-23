<?php

namespace App\Http\Controllers;

use App\Models\EditionPdfSnapshot;
use App\Models\FestivalEdition;
use App\Repositories\Contracts\FestivalEditionRepositoryInterface;
use App\Services\PdfReportCatalogService;
use App\Services\WorkspaceContextService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PdfReportController extends Controller
{
    public function __construct(
        protected WorkspaceContextService $workspaceContextService,
        protected FestivalEditionRepositoryInterface $editionRepository,
        protected PdfReportCatalogService $catalogService,
    ) {}

    /**
     * 年次別 PDF 帳票センター画面の表示
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', EditionPdfSnapshot::class);

        $editions = $this->editionRepository->getAllWithCounts();
        $selectedEdition = null;

        if ($request->filled('festival_edition_id') && is_numeric($request->input('festival_edition_id'))) {
            $found = $editions->firstWhere('id', (int) $request->input('festival_edition_id'));
            if ($found instanceof FestivalEdition) {
                $selectedEdition = $found;
            }
        }

        if ($selectedEdition === null) {
            $selectedEdition = $this->workspaceContextService->getSelectedEdition($request) ?? $editions->first();
        }

        abort_if($selectedEdition === null, 404, '開催回次が登録されていません。');

        $centerData = $this->catalogService->buildCenterData(
            edition: $selectedEdition,
            editions: $editions,
            user: $request->user(),
            query: $request->query(),
        );

        return view('pdf_reports.index', [
            'center' => $centerData,
        ]);
    }
}
