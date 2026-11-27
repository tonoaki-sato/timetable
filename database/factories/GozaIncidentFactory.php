<?php

namespace Database\Factories;

use App\Enums\Goza\GozaIncidentCategory;
use App\Enums\Goza\GozaIncidentSeverity;
use App\Models\GozaApplication;
use App\Models\GozaIncident;
use App\Models\Timetable;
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
            'goza_application_id' => GozaApplication::factory(),
            'timetable_id' => Timetable::factory(),
            'category' => GozaIncidentCategory::BoundaryViolation->value,
            'severity' => GozaIncidentSeverity::Warning->value,
            'description' => 'テストインシデント記録',
            'occurred_at' => now(),
            'reported_by' => User::factory(),
        ];
    }
}
