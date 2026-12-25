<?php

namespace App\Repositories\Eloquent;

use App\Models\GozaIncident;
use App\Repositories\Contracts\GozaIncidentRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Override;

class GozaIncidentRepository implements GozaIncidentRepositoryInterface
{
    #[Override]
    public function getForEdition(int $editionId, ?string $severity = null, ?int $incidentDay = null): Collection
    {
        $query = GozaIncident::query()
            ->where('festival_edition_id', $editionId)
            ->with(['application.vendor', 'reporter'])
            ->orderByDesc('occurred_at')
            ->orderByDesc('id');

        if ($severity !== null && $severity !== '') {
            $query->where('severity', $severity);
        }

        if ($incidentDay !== null) {
            $query->where('incident_day', $incidentDay);
        }

        return $query->get();
    }

    #[Override]
    public function countForEdition(int $editionId): int
    {
        return GozaIncident::query()
            ->where('festival_edition_id', $editionId)
            ->count();
    }

    #[Override]
    public function create(array $attributes): GozaIncident
    {
        return GozaIncident::create($attributes);
    }

    #[Override]
    public function delete(GozaIncident $incident): bool
    {
        return (bool) $incident->delete();
    }
}
