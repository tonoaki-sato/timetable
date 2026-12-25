<?php

namespace App\Models;

use App\Enums\Goza\GozaIncidentCategory;
use App\Enums\Goza\GozaIncidentSeverity;
use App\Presenters\GozaIncidentPresenter;
use Database\Factories\GozaIncidentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'festival_edition_id',
    'incident_day',
    'goza_application_id',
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

    protected ?GozaIncidentPresenter $presenterInstance = null;

    public function presenter(): GozaIncidentPresenter
    {
        return $this->presenterInstance ??= new GozaIncidentPresenter($this);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'festival_edition_id' => 'integer',
            'incident_day' => 'integer',
            'goza_application_id' => 'integer',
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

    public function festivalEdition(): BelongsTo
    {
        return $this->belongsTo(FestivalEdition::class, 'festival_edition_id');
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(GozaApplication::class, 'goza_application_id');
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }
}
