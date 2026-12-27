<?php

namespace App\Http\Controllers;

use App\Models\EditionPdfSnapshot;
use App\Services\PdfReportCatalogService;
use App\Services\WorkspaceContextService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PdfReportController extends Controller
{
    public function __construct(
        protected WorkspaceContextService $workspaceContextService,
        protected PdfReportCatalogService $catalogService,
    ) {}

    /**
     * 年次別 PDF 帳票センター画面の表示
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', EditionPdfSnapshot::class);

        $selectedEdition = $this->workspaceContextService->resolveEditionForRequest($request);

        abort_if($selectedEdition === null, 404, '開催回次が登録されていません。');

        $centerData = $this->catalogService->buildCenterData(
            edition: $selectedEdition,
            user: $request->user(),
            query: $request->query(),
        );

        return view('pdf_reports.index', [
            'center' => $centerData,
        ]);
    }
}
