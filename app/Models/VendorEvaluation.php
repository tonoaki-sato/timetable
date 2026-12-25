<?php

namespace App\Models;

use App\Enums\Vendor\VendorEvaluationGrade;
use Database\Factories\VendorEvaluationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'vendor_id',
    'festival_edition_id',
    'grade',
    'issue_tags',
    'notes',
])]
class VendorEvaluation extends Model
{
    /** @use HasFactory<VendorEvaluationFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'vendor_id' => 'integer',
            'festival_edition_id' => 'integer',
            'issue_tags' => 'array',
        ];
    }

    public function getGradeEnumAttribute(): VendorEvaluationGrade
    {
        return VendorEvaluationGrade::tryFrom((string) $this->grade) ?? VendorEvaluationGrade::Normal;
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'vendor_id');
    }

    public function festivalEdition(): BelongsTo
    {
        return $this->belongsTo(FestivalEdition::class, 'festival_edition_id');
    }
}
