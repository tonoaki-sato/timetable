<?php

namespace App\Http\Controllers;

use App\Http\Requests\Goza\StoreGozaItemRequest;
use App\Http\Requests\Goza\UpdateGozaFeeMasterRequest;
use App\Http\Requests\Goza\UpdateGozaItemRequest;
use App\Models\GozaFeeMaster;
use App\Models\GozaItem;
use App\Services\GozaPricingMasterService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class GozaPricingController extends Controller
{
    public function __construct(
        protected GozaPricingMasterService $pricingService
    ) {}

    public function index(): View
    {
        $this->authorize('viewAny', GozaFeeMaster::class);

        return view('goza.pricing.index', $this->pricingService->getIndexViewData());
    }

    public function updateFeeMaster(UpdateGozaFeeMasterRequest $request, GozaFeeMaster $feeMaster): RedirectResponse
    {
        $this->authorize('manage', GozaFeeMaster::class);

        $updated = $this->pricingService->updateFeeMaster($feeMaster, $request->validated());

        return redirect()->route('goza.pricing.index')
            ->with('success', "出店料「{$updated->display_label}」を改定しました。");
    }

    public function storeRentalItem(StoreGozaItemRequest $request): RedirectResponse
    {
        $this->authorize('manage', GozaItem::class);

        $item = $this->pricingService->createRentalItem($request->validated());

        return redirect()->route('goza.pricing.index')
            ->with('success', "ござ市貸出品「{$item->name}」を登録しました。");
    }

    public function updateRentalItem(UpdateGozaItemRequest $request, GozaItem $rentalItem): RedirectResponse
    {
        $this->authorize('manage', GozaItem::class);

        $updated = $this->pricingService->updateRentalItem($rentalItem, $request->validated());

        return redirect()->route('goza.pricing.index')
            ->with('success', "ござ市貸出品「{$updated->name}」を更新しました。");
    }

    public function destroyRentalItem(GozaItem $rentalItem): RedirectResponse
    {
        $this->authorize('manage', GozaItem::class);

        $name = $rentalItem->name;
        $this->pricingService->deleteRentalItem($rentalItem);

        return redirect()->route('goza.pricing.index')
            ->with('success', "ござ市貸出品・当日販売品「{$name}」を削除しました。");
    }
}
