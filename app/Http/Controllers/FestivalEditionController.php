<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreFestivalEditionRequest;
use App\Http\Requests\UpdateFestivalEditionRequest;
use App\Models\FestivalEdition;
use App\Services\FestivalEditionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class FestivalEditionController extends Controller
{
    public function __construct(
        protected FestivalEditionService $festivalEditionService
    ) {}

    public function index(): View
    {
        $this->authorize('viewAny', FestivalEdition::class);

        $editions = $this->festivalEditionService->getAllWithCounts();

        return view('festival_editions.index', [
            'editions' => $editions,
        ]);
    }

    public function store(StoreFestivalEditionRequest $request): RedirectResponse
    {
        $this->authorize('create', FestivalEdition::class);

        $edition = $this->festivalEditionService->createEdition($request->validated());

        return redirect()->route('festival-editions.index')
            ->with('success', "開催回次「{$edition->name}」を登録しました。");
    }

    public function update(UpdateFestivalEditionRequest $request, FestivalEdition $festivalEdition): RedirectResponse
    {
        $this->authorize('update', $festivalEdition);

        $updated = $this->festivalEditionService->updateEdition($festivalEdition, $request->validated());

        return redirect()->route('festival-editions.index')
            ->with('success', "開催回次「{$updated->name}」を更新しました。");
    }

    public function destroy(FestivalEdition $festivalEdition): RedirectResponse
    {
        $this->authorize('delete', $festivalEdition);

        $name = $festivalEdition->name;
        $this->festivalEditionService->deleteEdition($festivalEdition);

        return redirect()->route('festival-editions.index')
            ->with('success', "開催回次「{$name}」を削除しました。");
    }
}
