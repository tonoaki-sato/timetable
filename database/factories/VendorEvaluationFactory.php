<?php

namespace Database\Factories;

use App\Enums\Vendor\VendorEvaluationGrade;
use App\Models\FestivalEdition;
use App\Models\Vendor;
use App\Models\VendorEvaluation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VendorEvaluation>
 */
class VendorEvaluationFactory extends Factory
{
    protected $model = VendorEvaluation::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'vendor_id' => Vendor::factory(),
            'festival_edition_id' => FestivalEdition::factory(),
            'grade' => VendorEvaluationGrade::Good->value,
            'issue_tags' => [],
            'notes' => null,
        ];
    }
}
