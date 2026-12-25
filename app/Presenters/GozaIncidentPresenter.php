<?php

namespace App\Presenters;

use App\Models\GozaIncident;

class GozaIncidentPresenter
{
    public function __construct(
        protected GozaIncident $incident,
    ) {}

    public function incidentDayLabel(): string
    {
        return match ($this->incident->incident_day) {
            1 => '1日目',
            2 => '2日目',
            default => 'その他',
        };
    }
}
