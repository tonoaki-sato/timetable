<?php

namespace App\Http\Controllers;

use App\Http\Requests\Rental\ReorderRentalBreakdownGroupsRequest;
use App\Http\Requests\Rental\StoreRentalBreakdownGroupRequest;
use App\Http\Requests\Rental\UpdateRentalBreakdownGroupRequest;
use App\Models\FestivalEdition;
use App\Models\RentalBreakdownGroup;
use App\Models\RentalOrder;
use App\Services\Rental\RentalBreakdownGroupManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class RentalBreakdownGroupController extends Controller
{
    public function __construct(
        protected RentalBreakdownGroupManager $groupManager,
    ) {}

    public function store(StoreRentalBreakdownGroupRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $edition = FestivalEdition::findOrFail((int) $validated['festival_edition_id']);
        $group = $this->groupManager->createGroup($edition, $validated);

        return redirect()
            ->route('equipments.rentals.breakdown', ['festival_edition_id' => $edition->id])
            ->with('status', "グループ「{$group->name}」を追加しました。");
    }

    public function update(UpdateRentalBreakdownGroupRequest $request, RentalBreakdownGroup $group): RedirectResponse
    {
        $updated = $this->groupManager->updateGroup($group, $request->validated());

        return redirect()
            ->route('equipments.rentals.breakdown', ['festival_edition_id' => $updated->festival_edition_id])
            ->with('status', "グループ「{$updated->name}」を更新しました。");
    }

    public function destroy(Request $request, RentalBreakdownGroup $group): RedirectResponse
    {
        $this->authorize('update', RentalOrder::class);

        $editionId = $group->festival_edition_id;
        $name = $group->name;
        $this->groupManager->deleteGroup($group);

        return redirect()
            ->route('equipments.rentals.breakdown', ['festival_edition_id' => $editionId])
            ->with('status', "グループ「{$name}」を削除しました。");
    }

    public function reorder(ReorderRentalBreakdownGroupsRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $edition = FestivalEdition::findOrFail((int) $validated['festival_edition_id']);

        $this->groupManager->reorderGroups($edition, $validated['group_ids']);

        return response()->json([
            'success' => true,
            'message' => 'グループの表示順を更新しました。',
        ]);
    }
}
