<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreVendorEvaluationRequest;
use App\Models\Vendor;
use App\Models\VendorEvaluation;
use App\Services\VendorService;
use Illuminate\Http\RedirectResponse;

class VendorEvaluationController extends Controller
{
    public function __construct(
        protected VendorService $vendorService
    ) {}

    public function store(StoreVendorEvaluationRequest $request, Vendor $vendor): RedirectResponse
    {
        $this->authorize('manageEvaluations', Vendor::class);

        $this->vendorService->saveEvaluation($vendor, $request->validated());

        return redirect()->route('vendors.index')
            ->with('success', "「{$vendor->name}」の開催回別評価を登録しました。");
    }

    public function destroy(Vendor $vendor, VendorEvaluation $evaluation): RedirectResponse
    {
        $this->authorize('manageEvaluations', Vendor::class);

        if ($evaluation->vendor_id !== $vendor->id) {
            abort(404);
        }

        $this->vendorService->deleteEvaluation($evaluation);

        return redirect()->route('vendors.index')
            ->with('success', "「{$vendor->name}」の評価記録を削除しました。");
    }
}
