<?php

namespace App\Services;

use App\Models\FestivalEdition;
use App\Models\GozaApplication;
use App\Models\GozaIncident;
use App\Models\Timetable;
use Illuminate\Database\Eloquent\Collection;

class GozaIncidentService
{
    /**
     * 指定運行日のインシデント記録一覧および選択用確定申込を取得
     *
     * @return array{
     *   incidents: Collection<int, GozaIncident>,
     *   applications: Collection<int, GozaApplication>
     * }
     */
    public function getScreenData(Timetable $timetable): array
    {
        $editionId = $timetable->festival_edition_id ?? FestivalEdition::orderedDesc()->value('id');

        $incidents = GozaIncident::query()
            ->where('timetable_id', $timetable->id)
            ->with(['application.vendor', 'reporter'])
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->get();

        $applications = $editionId
            ? GozaApplication::query()
                ->where('festival_edition_id', $editionId)
                ->with(['vendor'])
                ->orderBy('application_code')
                ->get()
            : new Collection;

        return [
            'incidents' => $incidents,
            'applications' => $applications,
        ];
    }

    /**
     * インシデントを記録
     *
     * @param  array<string, mixed>  $data
     */
    public function store(Timetable $timetable, array $data, ?int $userId): GozaIncident
    {
        return GozaIncident::create([
            'timetable_id' => $timetable->id,
            'goza_application_id' => $data['goza_application_id'],
            'category' => $data['category'],
            'severity' => $data['severity'],
            'description' => trim((string) $data['description']),
            'occurred_at' => $data['occurred_at'] ?? now(),
            'reported_by' => $userId,
        ]);
    }

    /**
     * インシデント記録を削除
     */
    public function delete(GozaIncident $incident): void
    {
        $incident->delete();
    }
}
