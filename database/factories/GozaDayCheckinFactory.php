<?php

namespace Database\Factories;

use App\Enums\Goza\GozaAttendanceStatus;
use App\Models\GozaApplication;
use App\Models\GozaDayCheckin;
use App\Models\Timetable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GozaDayCheckin>
 */
class GozaDayCheckinFactory extends Factory
{
    protected $model = GozaDayCheckin::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'goza_application_id' => GozaApplication::factory(),
            'timetable_id' => Timetable::factory(),
            'attendance_status' => GozaAttendanceStatus::Expected->value,
            'collected_amount' => 0,
            'payment_completed' => false,
            'notes' => null,
        ];
    }
}
