<?php

namespace App\Models;

use App\Enums\VisitorMap\VisitorBaseMapSource;
use App\Enums\VisitorMap\VisitorMapLayoutTemplate;
use App\Enums\VisitorMap\VisitorMapPaperSize;
use App\Enums\VisitorMap\VisitorMapStatus;
use App\Enums\VisitorMap\VisitorMapThemeStyle;
use App\Presenters\VisitorMapPresenter;
use Database\Factories\VisitorMapFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'festival_edition_id',
    'source_timetable_id',
    'title',
    'subtitle',
    'status',
    'layout_template',
    'paper_size',
    'theme_style',
    'theme_bg_color',
    'base_map_source',
    'builtin_map_key',
    'custom_base_map_path',
    'custom_base_map_mime',
    'custom_south_base_map_path',
    'custom_south_base_map_mime',
    'north_emblem_path',
    'south_emblem_path',
    'canvas_viewbox',
    'show_legend',
    'footer_note',
    'credit_text',
    'created_by',
])]
class VisitorMap extends Model
{
    /** @use HasFactory<VisitorMapFactory> */
    use HasFactory;

    protected ?VisitorMapPresenter $presenterInstance = null;

    public function presenter(): VisitorMapPresenter
    {
        return $this->presenterInstance ??= new VisitorMapPresenter($this);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'festival_edition_id' => 'integer',
            'source_timetable_id' => 'integer',
            'status' => VisitorMapStatus::class,
            'layout_template' => VisitorMapLayoutTemplate::class,
            'paper_size' => VisitorMapPaperSize::class,
            'theme_style' => VisitorMapThemeStyle::class,
            'base_map_source' => VisitorBaseMapSource::class,
            'show_legend' => 'boolean',
            'created_by' => 'integer',
        ];
    }

    public function festivalEdition(): BelongsTo
    {
        return $this->belongsTo(FestivalEdition::class, 'festival_edition_id');
    }

    public function sourceTimetable(): BelongsTo
    {
        return $this->belongsTo(Timetable::class, 'source_timetable_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function categories(): HasMany
    {
        return $this->hasMany(VisitorMapCategory::class, 'visitor_map_id')
            ->orderBy('display_order')
            ->orderBy('id');
    }

    public function spots(): HasMany
    {
        return $this->hasMany(VisitorMapSpot::class, 'visitor_map_id')
            ->orderBy('pin_number')
            ->orderBy('display_order')
            ->orderBy('id');
    }

    public function facilities(): HasMany
    {
        return $this->hasMany(VisitorMapFacility::class, 'visitor_map_id')
            ->orderBy('id');
    }

    public function scopeForEdition(Builder $query, ?int $editionId): Builder
    {
        if ($editionId !== null) {
            return $query->where('festival_edition_id', $editionId);
        }

        return $query;
    }

    /**
     * canvas_viewbox ("0 0 960 330") から幅・高さを取得
     *
     * @return array{minX: float, minY: float, width: float, height: float}
     */
    public function getViewboxRect(): array
    {
        $parts = preg_split('/[\s,]+/', trim((string) $this->canvas_viewbox));
        if (is_array($parts) && count($parts) === 4) {
            $w = (float) $parts[2];
            $h = (float) $parts[3];
            if ($w > 0 && $h > 0) {
                return [
                    'minX' => (float) $parts[0],
                    'minY' => (float) $parts[1],
                    'width' => $w,
                    'height' => $h,
                ];
            }
        }

        return ['minX' => 0.0, 'minY' => 0.0, 'width' => 960.0, 'height' => 330.0];
    }
}
