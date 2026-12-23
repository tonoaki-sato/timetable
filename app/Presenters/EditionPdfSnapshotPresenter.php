<?php

namespace App\Presenters;

use App\Enums\PdfReportCategory;
use App\Models\EditionPdfSnapshot;

class EditionPdfSnapshotPresenter
{
    public function __construct(
        protected EditionPdfSnapshot $snapshot,
    ) {}

    public function formattedFileSize(): string
    {
        $bytes = max(0, (int) $this->snapshot->file_size_bytes);
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2).' MB';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 1).' KB';
        }

        return number_format($bytes).' B';
    }

    public function shortHash(): string
    {
        return substr((string) $this->snapshot->sha256_hash, 0, 10);
    }

    public function createdAtLabel(): string
    {
        return $this->snapshot->created_at?->format('Y/m/d H:i') ?? '—';
    }

    public function createdAtShortLabel(): string
    {
        return $this->snapshot->created_at?->format('m/d H:i') ?? '—';
    }

    public function categoryLabel(): string
    {
        return $this->snapshot->categoryEnum()?->shortLabel() ?? (string) $this->snapshot->category;
    }

    public function categoryIcon(): string
    {
        return $this->snapshot->categoryEnum()?->icon() ?? '📄';
    }

    public function categoryBadgeClasses(): string
    {
        return $this->snapshot->categoryEnum()?->badgeClasses() ?? PdfReportCategory::Operations->badgeClasses();
    }

    public function displayTitle(): string
    {
        if ($this->snapshot->target_label) {
            return $this->snapshot->report_title.'（'.$this->snapshot->target_label.'）';
        }

        return $this->snapshot->report_title;
    }

    public function optionsSummary(): string
    {
        $options = $this->snapshot->generation_options;
        if (! is_array($options) || $options === []) {
            return '';
        }

        $parts = [];
        if (isset($options['year']) && $options['year'] !== null) {
            $parts[] = $options['year'].'年';
        }
        if (isset($options['staff_scope'])) {
            $parts[] = $options['staff_scope'] === 'edition' ? '当該回次配置' : '全稼働スタッフ';
        }
        if (! empty($options['target_date'])) {
            $parts[] = '日付: '.$options['target_date'];
        }
        if (! empty($options['time_slot_mode'])) {
            $parts[] = $options['time_slot_mode'] === 'expanded' ? '時間帯展開' : '時間帯統合';
        }

        return implode(' / ', $parts);
    }

    /**
     * @return array<string, mixed>
     */
    public function toEditPayload(): array
    {
        return [
            'id' => $this->snapshot->id,
            'display_title' => $this->displayTitle(),
            'version_label' => $this->snapshot->version_label,
            'notes' => $this->snapshot->notes ?? '',
            'is_locked' => $this->snapshot->is_locked,
            'contains_sensitive' => $this->snapshot->contains_sensitive,
            'update_url' => route('pdf-reports.snapshots.update', $this->snapshot),
        ];
    }
}
