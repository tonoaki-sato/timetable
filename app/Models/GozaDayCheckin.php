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
    'day1_attendance_status',
    'day2_attendance_status',
    'payment_completed',
    'collected_amount',
    'collected_day',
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
            'payment_completed' => 'boolean',
            'collected_amount' => 'integer',
            'collected_day' => 'integer',
        ];
    }

    public function getDay1AttendanceStatusEnumAttribute(): GozaAttendanceStatus
    {
        return GozaAttendanceStatus::tryFrom((string) $this->day1_attendance_status) ?? GozaAttendanceStatus::Expected;
    }

    public function getDay2AttendanceStatusEnumAttribute(): GozaAttendanceStatus
    {
        return GozaAttendanceStatus::tryFrom((string) $this->day2_attendance_status) ?? GozaAttendanceStatus::Expected;
    }

    public function attendanceEnumForDay(int $day): GozaAttendanceStatus
    {
        return $day === 2
            ? $this->day2_attendance_status_enum
            : $this->day1_attendance_status_enum;
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(GozaApplication::class, 'goza_application_id');
    }
}
