<?php

namespace Database\Factories;

use App\Enums\Goza\GozaBoothCategory;
use App\Models\GozaApplication;
use App\Models\GozaApplicationLine;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GozaApplicationLine>
 */
class GozaApplicationLineFactory extends Factory
{
    protected $model = GozaApplicationLine::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'goza_application_id' => GozaApplication::factory(),
            'booth_category' => GozaBoothCategory::General->value,
            'booth_units' => 1.0,
            'unit_fee' => 5000,
            'subtotal_fee' => 5000,
        ];
    }
}
