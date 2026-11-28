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
        $incident = GozaIncident::create([
            'timetable_id' => $timetable->id,
            'goza_application_id' => $data['goza_application_id'],
            'category' => $data['category'],
            'severity' => $data['severity'],
            'description' => trim((string) $data['description']),
            'occurred_at' => $data['occurred_at'] ?? now(),
            'reported_by' => $userId,
        ]);

        return $incident->load(['application.vendor', 'reporter']);
    }

    /**
     * インシデント記録を削除
     */
    public function delete(GozaIncident $incident): void
    {
        $incident->delete();
    }

    public function countForTimetable(Timetable $timetable): int
    {
        return GozaIncident::query()
            ->where('timetable_id', $timetable->id)
            ->count();
    }

    /**
     * インシデント1件をJSONレスポンス用に整形
     *
     * @return array<string, mixed>
     */
    public function formatIncidentPayload(GozaIncident $incident, Timetable $timetable, bool $canDelete): array
    {
        return [
            'id' => $incident->id,
            'occurred_at_label' => $incident->occurred_at?->format('m/d H:i') ?? '—',
            'severity' => (string) $incident->severity,
            'severity_label' => $incident->severity_enum->label(),
            'severity_badge_classes' => $incident->severity_enum->badgeClasses(),
            'category' => (string) $incident->category,
            'category_label' => $incident->category_enum->label(),
            'vendor_name' => $incident->application?->vendor?->name,
            'application_code' => $incident->application?->application_code,
            'description' => $incident->description,
            'reporter_name' => $incident->reporter?->name ?? '—',
            'can_delete' => $canDelete,
            'delete_url' => route('timetables.goza.incidents.destroy', [$timetable, $incident]),
        ];
    }
}
