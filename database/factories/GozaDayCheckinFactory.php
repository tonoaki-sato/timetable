<?php

namespace Database\Factories;

use App\Enums\Goza\GozaAttendanceStatus;
use App\Models\GozaApplication;
use App\Models\GozaDayCheckin;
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
            'day1_attendance_status' => GozaAttendanceStatus::Expected->value,
            'day2_attendance_status' => GozaAttendanceStatus::Expected->value,
            'payment_completed' => false,
            'collected_amount' => 0,
            'collected_day' => null,
            'notes' => null,
        ];
    }
}
