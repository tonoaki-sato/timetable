<?php

namespace Database\Factories;

use App\Models\EditionSection;
use App\Models\FestivalEdition;
use App\Models\Section;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EditionSection>
 */
class EditionSectionFactory extends Factory
{
    protected $model = EditionSection::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'festival_edition_id' => FestivalEdition::factory(),
            'section_id' => Section::factory(),
            'meeting_point' => null,
            'notes' => null,
        ];
    }
}
