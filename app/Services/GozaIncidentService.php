<?php

namespace App\Services;

use App\Models\FestivalEdition;
use App\Models\GozaApplication;
use App\Models\GozaIncident;
use App\Repositories\Contracts\GozaApplicationRepositoryInterface;
use App\Repositories\Contracts\GozaIncidentRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class GozaIncidentService
{
    public function __construct(
        protected GozaIncidentRepositoryInterface $incidentRepository,
        protected GozaApplicationRepositoryInterface $applicationRepository,
    ) {}

    /**
     * 指定開催回次のインシデント記録一覧および選択用申込一覧を取得
     *
     * @return array{
     *   incidents: Collection<int, GozaIncident>,
     *   applications: Collection<int, GozaApplication>
     * }
     */
    public function getScreenData(FestivalEdition $edition): array
    {
        return [
            'incidents' => $this->incidentRepository->getForEdition((int) $edition->id),
            'applications' => $this->applicationRepository->getForEdition((int) $edition->id),
        ];
    }

    /**
     * インシデントを記録
     *
     * @param  array<string, mixed>  $data
     */
    public function store(FestivalEdition $edition, array $data, ?int $userId): GozaIncident
    {
        $incidentDay = isset($data['incident_day']) && $data['incident_day'] !== '' && $data['incident_day'] !== null
            ? (int) $data['incident_day']
            : null;

        $incident = $this->incidentRepository->create([
            'festival_edition_id' => $edition->id,
            'incident_day' => $incidentDay,
            'goza_application_id' => $data['goza_application_id'] ?? null,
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
        $this->incidentRepository->delete($incident);
    }

    public function countForEdition(FestivalEdition $edition): int
    {
        return $this->incidentRepository->countForEdition((int) $edition->id);
    }

    /**
     * インシデント1件をJSONレスポンス用に整形
     *
     * @return array<string, mixed>
     */
    public function formatIncidentPayload(GozaIncident $incident, bool $canDelete): array
    {
        return [
            'id' => $incident->id,
            'incident_day' => $incident->incident_day,
            'incident_day_label' => $incident->presenter()->incidentDayLabel(),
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
            'delete_url' => route('goza.incidents.destroy', $incident),
        ];
    }
}
