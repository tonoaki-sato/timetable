<?php

namespace Database\Factories;

use App\Enums\SectionStaffRole;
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
            'role' => SectionStaffRole::Member->value,
            'target_date' => null,
            'is_day_of' => false,
            'is_fixed' => false,
            'notes' => null,
        ];
    }

    /**
     * 班長/主担当状態
     */
    public function leader(): static
    {
        return $this->state(fn (): array => [
            'role' => SectionStaffRole::Leader->value,
        ]);
    }

    /**
     * 当日追加配置状態
     */
    public function dayOf(string $targetDate): static
    {
        return $this->state(fn (): array => [
            'is_day_of' => true,
            'target_date' => $targetDate,
        ]);
    }

    /**
     * 専任固定状態
     */
    public function fixed(): static
    {
        return $this->state(fn (): array => [
            'is_fixed' => true,
        ]);
    }
}
