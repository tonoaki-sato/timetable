<?php

namespace Database\Factories;

use App\Enums\StaffAttendanceStatus;
use App\Models\FestivalEdition;
use App\Models\Staff;
use App\Models\StaffDayCheckin;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StaffDayCheckin>
 */
class StaffDayCheckinFactory extends Factory
{
    protected $model = StaffDayCheckin::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'festival_edition_id' => FestivalEdition::factory(),
            'target_date' => now()->toDateString(),
            'staff_id' => Staff::factory(),
            'attendance_status' => StaffAttendanceStatus::Unconfirmed->value,
            'checked_in_at' => null,
            'badge_distributed' => false,
            'happi_distributed' => false,
            'materials_distributed' => false,
            'checked_in_by_user_id' => null,
            'notes' => null,
        ];
    }

    public function present(): static
    {
        return $this->state(fn (): array => [
            'attendance_status' => StaffAttendanceStatus::Present->value,
            'checked_in_at' => now(),
        ]);
    }

    public function late(): static
    {
        return $this->state(fn (): array => [
            'attendance_status' => StaffAttendanceStatus::Late->value,
            'checked_in_at' => now(),
        ]);
    }

    public function absent(): static
    {
        return $this->state(fn (): array => [
            'attendance_status' => StaffAttendanceStatus::Absent->value,
            'checked_in_at' => null,
        ]);
    }
}
