<?php

namespace App\Repositories\Contracts;

use App\Models\GozaIncident;
use Illuminate\Database\Eloquent\Collection;

interface GozaIncidentRepositoryInterface
{
    /**
     * @return Collection<int, GozaIncident>
     */
    public function getForEdition(int $editionId, ?string $severity = null, ?int $incidentDay = null): Collection;

    public function countForEdition(int $editionId): int;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): GozaIncident;

    public function delete(GozaIncident $incident): bool;
}
