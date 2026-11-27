<?php

namespace App\Models;

use App\Enums\Goza\GozaIncidentCategory;
use App\Enums\Goza\GozaIncidentSeverity;
use Database\Factories\GozaIncidentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'goza_application_id',
    'timetable_id',
    'category',
    'severity',
    'description',
    'occurred_at',
    'reported_by',
])]
class GozaIncident extends Model
{
    /** @use HasFactory<GozaIncidentFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'goza_application_id' => 'integer',
            'timetable_id' => 'integer',
            'occurred_at' => 'datetime',
            'reported_by' => 'integer',
        ];
    }

    public function getCategoryEnumAttribute(): GozaIncidentCategory
    {
        return GozaIncidentCategory::tryFrom((string) $this->category) ?? GozaIncidentCategory::Other;
    }

    public function getSeverityEnumAttribute(): GozaIncidentSeverity
    {
        return GozaIncidentSeverity::tryFrom((string) $this->severity) ?? GozaIncidentSeverity::Warning;
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(GozaApplication::class, 'goza_application_id');
    }

    public function timetable(): BelongsTo
    {
        return $this->belongsTo(Timetable::class, 'timetable_id');
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }
}
