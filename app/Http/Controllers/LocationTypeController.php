<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreLocationTypeRequest;
use App\Http\Requests\UpdateLocationTypeRequest;
use App\Models\LocationType;
use App\Services\LocationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LocationTypeController extends Controller
{
    public function __construct(
        protected LocationService $locationService
    ) {}

    /**
     * タイプ新規登録
     */
    public function store(StoreLocationTypeRequest $request): RedirectResponse|JsonResponse
    {
        $this->authorize('create', LocationType::class);

        $type = $this->locationService->createLocationType($request->validated());

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "拠点タイプ「{$type->label}」を追加しました。",
                'type' => $type,
            ]);
        }

        return redirect()->route('locations.index', ['open_types' => 1])
            ->with('status', "拠点タイプ「{$type->label}」を追加しました。");
    }

    /**
     * タイプ更新
     */
    public function update(UpdateLocationTypeRequest $request, LocationType $locationType): RedirectResponse|JsonResponse
    {
        $this->authorize('update', $locationType);

        $locationType = $this->locationService->updateLocationType($locationType, $request->validated());

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "拠点タイプ「{$locationType->label}」を更新しました。",
                'type' => $locationType,
            ]);
        }

        return redirect()->route('locations.index', ['open_types' => 1])
            ->with('status', "拠点タイプ「{$locationType->label}」を更新しました。");
    }

    /**
     * タイプ削除
     */
    public function destroy(Request $request, LocationType $locationType): RedirectResponse|JsonResponse
    {
        $this->authorize('delete', $locationType);

        if ($this->locationService->hasLocationsForType($locationType)) {
            $msg = "拠点タイプ「{$locationType->label}」は既に拠点が紐付いているため削除できません。";
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }

            return redirect()->route('locations.index', ['open_types' => 1])->withErrors(['error' => $msg]);
        }

        $label = $locationType->label;
        $this->locationService->deleteLocationType($locationType);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "拠点タイプ「{$label}」を削除しました。",
            ]);
        }

        return redirect()->route('locations.index', ['open_types' => 1])
            ->with('status', "拠点タイプ「{$label}」を削除しました。");
    }
}
