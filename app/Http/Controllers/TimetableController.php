<?php

namespace App\Http\Controllers;

use App\Actions\Timetable\CloneTimetableAction;
use App\DTOs\Timetable\CloneTimetableOptionsDTO;
use App\Http\Requests\StoreTimetableRequest;
use App\Http\Requests\UpdateTimetableRequest;
use App\Models\Timetable;
use App\Repositories\Contracts\FestivalEditionRepositoryInterface;
use App\Services\EditionSectionService;
use App\Services\TimetableOverviewService;
use App\Services\TimetableService;
use App\Services\WorkspaceContextService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TimetableController extends Controller
{
    public function __construct(
        protected TimetableService $timetableService,
        protected TimetableOverviewService $timetableOverviewService,
        protected CloneTimetableAction $cloneTimetableAction,
        protected FestivalEditionRepositoryInterface $editionRepository,
        protected WorkspaceContextService $workspaceContextService,
        protected EditionSectionService $editionSectionService,
    ) {}

    /**
     * タイムテーブル一覧（運行日一覧）の表示
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Timetable::class);

        $viewData = $this->timetableService->getIndexViewData(
            status: $request->input('status')
        );
        $viewData['editions'] = $this->editionRepository->getAllWithCounts();
        $viewData['defaultEditionId'] = $this->workspaceContextService->getSelectedEdition($request)?->id;

        return view('timetables.index', $viewData);
    }

    /**
     * タイムテーブル新規登録処理
     */
    public function store(StoreTimetableRequest $request): RedirectResponse
    {
        $this->authorize('create', Timetable::class);

        $validated = $request->validated();

        if (! empty($validated['source_timetable_id'])) {
            $options = CloneTimetableOptionsDTO::fromValidated($validated);
            $result = $this->cloneTimetableAction->execute($validated, $options, $request->user());
            $timetable = $result['timetable'];
            $counts = $result['counts'];

            return redirect()->route('timetables.show', $timetable)
                ->with(
                    'success',
                    "過去の運行情報をもとに「{$timetable->name}」を作成しました（タスク {$counts['tasks']}件を引き継ぎ）。"
                );
        }

        $timetable = $this->timetableService->createTimetable(
            $validated,
            $request->user()
        );

        $redirectUrl = $request->input('redirect_to') === 'show'
            ? route('timetables.show', $timetable)
            : route('timetables.index');

        return redirect($redirectUrl)
            ->with('success', "タイムテーブル「{$timetable->name}」を登録しました。");
    }

    /**
     * タイムテーブル詳細画面の表示（タスク一覧含む）
     */
    public function show(Request $request, Timetable $timetable): View
    {
        $this->authorize('view', $timetable);

        $detailedTimetable = $this->timetableService->getTimetableDetails($timetable->id) ?? $timetable;
        $overview = $this->timetableOverviewService->getOverview($detailedTimetable);
        $editionSections = $detailedTimetable->festivalEdition !== null
            ? $this->editionSectionService->getEditionSectionsForEdition($detailedTimetable->festivalEdition)
            : collect();

        return view('timetables.show', [
            'timetable' => $detailedTimetable,
            'overview' => $overview,
            'editionSections' => $editionSections,
            'editions' => $this->editionRepository->getAllWithCounts(),
            'defaultEditionId' => $this->workspaceContextService->getSelectedEdition($request)?->id,
        ]);
    }

    /**
     * タイムテーブル更新処理
     */
    public function update(UpdateTimetableRequest $request, Timetable $timetable): RedirectResponse
    {
        $this->authorize('update', $timetable);

        $this->timetableService->updateTimetable($timetable, $request->validated());

        $redirectUrl = $request->input('redirect_to') === 'index'
            ? route('timetables.index')
            : route('timetables.show', $timetable);

        return redirect($redirectUrl)
            ->with('success', "タイムテーブル「{$timetable->name}」を更新しました。");
    }

    /**
     * タイムテーブル削除処理
     */
    public function destroy(Timetable $timetable): RedirectResponse
    {
        $this->authorize('delete', $timetable);

        $name = $timetable->name;
        $this->timetableService->deleteTimetable($timetable);

        return redirect()->route('timetables.index')
            ->with('success', "タイムテーブル「{$name}」を削除しました。");
    }
}
