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
    'collected_amount',
    'payment_completed',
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
            'collected_amount' => 'integer',
            'payment_completed' => 'boolean',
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
