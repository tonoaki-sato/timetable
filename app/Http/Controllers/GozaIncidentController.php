<?php

namespace App\Http\Controllers;

use App\Enums\Goza\GozaIncidentCategory;
use App\Enums\Goza\GozaIncidentSeverity;
use App\Http\Requests\Goza\StoreGozaIncidentRequest;
use App\Models\GozaIncident;
use App\Models\Timetable;
use App\Services\GozaIncidentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class GozaIncidentController extends Controller
{
    public function __construct(
        protected GozaIncidentService $incidentService,
    ) {}

    public function index(Timetable $timetable): View
    {
        $this->authorize('viewAny', GozaIncident::class);

        $data = $this->incidentService->getScreenData($timetable);

        return view('goza.incidents.index', [
            'timetable' => $timetable,
            'incidents' => $data['incidents'],
            'applications' => $data['applications'],
            'categories' => GozaIncidentCategory::cases(),
            'severities' => GozaIncidentSeverity::cases(),
        ]);
    }

    public function store(StoreGozaIncidentRequest $request, Timetable $timetable): RedirectResponse
    {
        $this->incidentService->store($timetable, $request->validated(), $request->user()?->id);

        return redirect()
            ->route('timetables.goza.incidents.index', $timetable)
            ->with('success', '現場インシデント・ルール違反を記録しました。事後評価画面へ自動引き継がれます。');
    }

    public function destroy(Timetable $timetable, GozaIncident $gozaIncident): RedirectResponse
    {
        $this->authorize('delete', $gozaIncident);

        $this->incidentService->delete($gozaIncident);

        return redirect()
            ->route('timetables.goza.incidents.index', $timetable)
            ->with('success', 'インシデント記録を削除しました。');
    }
}
