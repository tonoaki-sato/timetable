<?php

namespace App\Http\Controllers;

use App\Actions\Lane\DownloadLanesPdfAction;
use App\Models\EditionLane;
use App\Models\FestivalEdition;
use App\Repositories\Contracts\FestivalEditionRepositoryInterface;
use App\Services\WorkspaceContextService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * 開催回次別 担当班体制一覧のPDF帳票ダウンロードコントローラー
 */
class LanePrintController extends Controller
{
    public function __construct(
        protected DownloadLanesPdfAction $downloadLanesPdfAction,
        protected FestivalEditionRepositoryInterface $editionRepository,
        protected WorkspaceContextService $workspaceContextService,
    ) {}

    /**
     * 指定開催回次の担当班体制一覧PDFダウンロード
     */
    public function print(Request $request): Response
    {
        $this->authorize('viewAny', EditionLane::class);

        $edition = null;
        if ($request->filled('festival_edition_id') && is_numeric($request->input('festival_edition_id'))) {
            $edition = FestivalEdition::find((int) $request->input('festival_edition_id'));
        }

        $edition ??= $this->workspaceContextService->getSelectedEdition($request)
            ?? $this->editionRepository->getAllWithCounts()->first();

        if ($edition === null) {
            abort(404, '対象の開催回次が見つかりません。');
        }

        return $this->downloadLanesPdfAction->execute($edition);
    }
}
