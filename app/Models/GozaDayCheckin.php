<?php

namespace App\Models;

use App\Enums\Goza\GozaAttendanceStatus;
use Database\Factories\GozaDayCheckinFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'goza_application_id',
    'timetable_id',
    'attendance_status',
    'checked_in_at',
    'collected_amount',
    'payment_completed',
    'permit_issued',
    'base_garbage_bags_issued',
    'extra_bag_45l_qty',
    'extra_bag_45l_unit_price',
    'extra_bag_70l_qty',
    'extra_bag_70l_unit_price',
    'extra_bag_sales_amount',
    'weight_checked',
    'screen_checked',
    'permit_displayed',
    'notes',
])]
class GozaDayCheckin extends Model
{
    /** @use HasFactory<GozaDayCheckinFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'goza_application_id' => 'integer',
            'timetable_id' => 'integer',
            'checked_in_at' => 'datetime',
            'collected_amount' => 'integer',
            'payment_completed' => 'boolean',
            'permit_issued' => 'boolean',
            'base_garbage_bags_issued' => 'boolean',
            'extra_bag_45l_qty' => 'integer',
            'extra_bag_45l_unit_price' => 'integer',
            'extra_bag_70l_qty' => 'integer',
            'extra_bag_70l_unit_price' => 'integer',
            'extra_bag_sales_amount' => 'integer',
            'weight_checked' => 'boolean',
            'screen_checked' => 'boolean',
            'permit_displayed' => 'boolean',
        ];
    }

    public function getAttendanceStatusEnumAttribute(): GozaAttendanceStatus
    {
        return GozaAttendanceStatus::tryFrom((string) $this->attendance_status) ?? GozaAttendanceStatus::Expected;
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(GozaApplication::class, 'goza_application_id');
    }

    public function timetable(): BelongsTo
    {
        return $this->belongsTo(Timetable::class, 'timetable_id');
    }
}
