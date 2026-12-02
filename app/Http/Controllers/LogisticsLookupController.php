<?php

namespace App\Http\Controllers;

use App\Models\LogisticsOperation;
use App\Services\LogisticsOperationService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LogisticsLookupController extends Controller
{
    public function __construct(
        protected LogisticsOperationService $logisticsService,
    ) {}

    /**
     * 拠点・機材から逆引きする搬入出参照ビューの表示
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', LogisticsOperation::class);

        $edition = $this->logisticsService->resolveEdition(
            $request->integer('festival_edition_id') ?: null,
            $request
        );

        if ($edition === null) {
            return view('logistics.lookup', [
                'edition' => null,
                'operationsCount' => 0,
                'locationEntries' => collect(),
                'equipmentEntries' => collect(),
                'freeTextRows' => collect(),
            ]);
        }

        return view('logistics.lookup', $this->logisticsService->getLookupViewData($edition));
    }
}
