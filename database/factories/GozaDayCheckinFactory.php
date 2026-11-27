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
            'checked_in_at' => null,
            'collected_amount' => 0,
            'payment_completed' => false,
            'permit_issued' => false,
            'base_garbage_bags_issued' => false,
            'extra_bag_45l_qty' => 0,
            'extra_bag_45l_unit_price' => 0,
            'extra_bag_70l_qty' => 0,
            'extra_bag_70l_unit_price' => 0,
            'extra_bag_sales_amount' => 0,
            'weight_checked' => false,
            'screen_checked' => false,
            'permit_displayed' => false,
            'notes' => null,
        ];
    }
}
