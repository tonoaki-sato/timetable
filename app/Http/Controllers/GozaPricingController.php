<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreGozaRentalItemRequest;
use App\Http\Requests\UpdateGozaFeeMasterRequest;
use App\Http\Requests\UpdateGozaPricingSettingRequest;
use App\Http\Requests\UpdateGozaRentalItemRequest;
use App\Models\GozaFeeMaster;
use App\Models\GozaPricingSetting;
use App\Models\GozaRentalItem;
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

    public function storeRentalItem(StoreGozaRentalItemRequest $request): RedirectResponse
    {
        $this->authorize('manage', GozaRentalItem::class);

        $item = $this->pricingService->createRentalItem($request->validated());

        return redirect()->route('goza.pricing.index')
            ->with('success', "ござ市貸出品「{$item->name}」を登録しました。");
    }

    public function updateRentalItem(UpdateGozaRentalItemRequest $request, GozaRentalItem $rentalItem): RedirectResponse
    {
        $this->authorize('manage', GozaRentalItem::class);

        $updated = $this->pricingService->updateRentalItem($rentalItem, $request->validated());

        return redirect()->route('goza.pricing.index')
            ->with('success', "ござ市貸出品「{$updated->name}」を更新しました。");
    }

    public function destroyRentalItem(GozaRentalItem $rentalItem): RedirectResponse
    {
        $this->authorize('manage', GozaRentalItem::class);

        $name = $rentalItem->name;
        $this->pricingService->deleteRentalItem($rentalItem);

        return redirect()->route('goza.pricing.index')
            ->with('success', "ござ市貸出品「{$name}」を削除しました。");
    }

    public function updatePricingSetting(UpdateGozaPricingSettingRequest $request, GozaPricingSetting $setting): RedirectResponse
    {
        $this->authorize('manage', GozaPricingSetting::class);

        $updated = $this->pricingService->updatePricingSetting($setting, $request->validated());

        return redirect()->route('goza.pricing.index')
            ->with('success', "単価設定「{$updated->label}」を改定しました。");
    }
}
