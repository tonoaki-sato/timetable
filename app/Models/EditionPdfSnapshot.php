<?php

namespace App\Models;

use App\Enums\PdfReportCategory;
use App\Presenters\EditionPdfSnapshotPresenter;
use Database\Factories\EditionPdfSnapshotFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'festival_edition_id',
    'report_key',
    'category',
    'target_type',
    'target_id',
    'target_label',
    'report_title',
    'version_label',
    'batch_key',
    'generation_options',
    'storage_disk',
    'storage_path',
    'original_filename',
    'file_size_bytes',
    'sha256_hash',
    'contains_sensitive',
    'is_locked',
    'notes',
    'created_by',
])]
class EditionPdfSnapshot extends Model
{
    /** @use HasFactory<EditionPdfSnapshotFactory> */
    use HasFactory;

    protected ?EditionPdfSnapshotPresenter $presenterInstance = null;

    public function presenter(): EditionPdfSnapshotPresenter
    {
        return $this->presenterInstance ??= new EditionPdfSnapshotPresenter($this);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'festival_edition_id' => 'integer',
            'target_id' => 'integer',
            'generation_options' => 'array',
            'file_size_bytes' => 'integer',
            'contains_sensitive' => 'boolean',
            'is_locked' => 'boolean',
            'created_by' => 'integer',
        ];
    }

    public static function lookupKey(string $reportKey, ?string $targetType, ?int $targetId): string
    {
        return $reportKey.'|'.($targetType ?? '').'|'.($targetId ?? '');
    }

    public function categoryEnum(): ?PdfReportCategory
    {
        return PdfReportCategory::tryFrom((string) $this->category);
    }

    /**
     * @return BelongsTo<FestivalEdition, $this>
     */
    public function festivalEdition(): BelongsTo
    {
        return $this->belongsTo(FestivalEdition::class, 'festival_edition_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
