<?php

namespace Database\Factories;

use App\Enums\AssignmentPhase;
use App\Enums\StaffMobilityType;
use App\Models\EditionSection;
use App\Models\EditionSectionStaff;
use App\Models\Staff;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EditionSectionStaff>
 */
class EditionSectionStaffFactory extends Factory
{
    protected $model = EditionSectionStaff::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'edition_section_id' => EditionSection::factory(),
            'staff_id' => Staff::factory(),
            'assignment_phase' => AssignmentPhase::Planned->value,
            'mobility_type' => StaffMobilityType::Flexible->value,
            'target_date' => null,
            'notes' => null,
        ];
    }

    /**
     * 当日配置状態
     */
    public function dayOf(string $targetDate): static
    {
        return $this->state(fn (): array => [
            'assignment_phase' => AssignmentPhase::DayOf->value,
            'target_date' => $targetDate,
        ]);
    }

    /**
     * 専任固定状態
     */
    public function fixed(): static
    {
        return $this->state(fn (): array => [
            'mobility_type' => StaffMobilityType::Fixed->value,
        ]);
    }
}
