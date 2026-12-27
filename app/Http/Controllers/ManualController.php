<?php

namespace App\Http\Controllers;

use App\Services\ManualCatalogService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class ManualController extends Controller
{
    public function __construct(
        protected ManualCatalogService $manualCatalogService,
    ) {}

    /**
     * システム操作マニュアル画面を表示する
     */
    public function index(Request $request): View
    {
        return view('manual.index', $this->manualCatalogService->buildViewData($request->user()));
    }
}
