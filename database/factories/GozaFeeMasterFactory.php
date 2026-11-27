<?php

namespace Database\Factories;

use App\Enums\Goza\GozaBoothCategory;
use App\Models\GozaFeeMaster;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GozaFeeMaster>
 */
class GozaFeeMasterFactory extends Factory
{
    protected $model = GozaFeeMaster::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'booth_category' => GozaBoothCategory::General->value,
            'display_label' => '一般（物販・展示）',
            'member_first_unit_fee' => 2000,
            'member_extra_unit_fee' => 2500,
            'general_unit_fee' => 5000,
            'revised_at' => now()->toDateString(),
            'revision_note' => null,
        ];
    }
}
