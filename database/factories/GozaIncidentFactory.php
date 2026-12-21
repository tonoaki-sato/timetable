<?php

namespace Database\Factories;

use App\Enums\Goza\GozaIncidentCategory;
use App\Enums\Goza\GozaIncidentSeverity;
use App\Models\FestivalEdition;
use App\Models\GozaApplication;
use App\Models\GozaIncident;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GozaIncident>
 */
class GozaIncidentFactory extends Factory
{
    protected $model = GozaIncident::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'festival_edition_id' => FestivalEdition::factory(),
            'incident_day' => 1,
            'goza_application_id' => GozaApplication::factory(),
            'category' => GozaIncidentCategory::BoundaryViolation->value,
            'severity' => GozaIncidentSeverity::Warning->value,
            'description' => 'テストインシデント記録',
            'occurred_at' => now(),
            'reported_by' => User::factory(),
        ];
    }
}
