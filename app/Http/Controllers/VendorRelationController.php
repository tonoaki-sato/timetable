<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreVendorRelationRequest;
use App\Models\Vendor;
use App\Models\VendorRelation;
use App\Services\VendorService;
use Illuminate\Http\RedirectResponse;

class VendorRelationController extends Controller
{
    public function __construct(
        protected VendorService $vendorService
    ) {}

    public function store(StoreVendorRelationRequest $request, Vendor $vendor): RedirectResponse
    {
        $this->authorize('manageRelations', Vendor::class);

        $this->vendorService->saveRelation($vendor, $request->validated());

        return redirect()->route('vendors.index')
            ->with('success', "「{$vendor->name}」の相性・配置関係を設定しました。");
    }

    public function destroy(Vendor $vendor, VendorRelation $relation): RedirectResponse
    {
        $this->authorize('manageRelations', Vendor::class);

        if ($relation->vendor_id !== $vendor->id) {
            abort(404);
        }

        $this->vendorService->deleteRelation($relation);

        return redirect()->route('vendors.index')
            ->with('success', "「{$vendor->name}」の相性・配置関係を解除しました。");
    }
}
