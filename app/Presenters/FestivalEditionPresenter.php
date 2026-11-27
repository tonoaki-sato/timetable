<?php

namespace App\Presenters;

use App\Models\FestivalEdition;

class FestivalEditionPresenter
{
    public function __construct(
        protected FestivalEdition $edition
    ) {}

    public function statusLabel(): string
    {
        return $this->edition->status_enum->label();
    }

    public function statusBadgeClasses(): string
    {
        return $this->edition->status_enum->badgeClasses();
    }

    public function timetableRangeText(): string
    {
        $timetables = $this->edition->timetables;
        if ($timetables->isEmpty()) {
            return '未紐づけ';
        }

        $dates = $timetables
            ->map(fn ($t): string => $t->target_date?->format('m/d') ?? '')
            ->filter()
            ->implode(' / ');

        return $dates !== '' ? $dates : '未設定';
    }

    /**
     * @return array<string, mixed>
     */
    public function toModalPayload(): array
    {
        return [
            'id' => $this->edition->id,
            'year' => $this->edition->year,
            'edition_number' => $this->edition->edition_number,
            'name' => $this->edition->name,
            'status' => $this->edition->status,
            'status_label' => $this->statusLabel(),
            'status_badge_classes' => $this->statusBadgeClasses(),
            'notes' => $this->edition->notes ?? '',
            'timetable_count' => $this->edition->timetables_count ?? $this->edition->timetables->count(),
            'timetable_range' => $this->timetableRangeText(),
            'timetables' => $this->edition->timetables->map(fn ($t): array => [
                'id' => $t->id,
                'name' => $t->name,
                'target_date' => $t->target_date?->format('Y-m-d') ?? '',
                'reception_start_time' => substr((string) ($t->goza_reception_start_time ?? '09:00:00'), 0, 5),
                'status' => $t->status,
                'status_label' => $t->presenter()->statusLabel(),
                'status_badge_classes' => $t->presenter()->statusBadgeClass(),
                'show_url' => route('timetables.show', $t),
            ])->values()->all(),
            'goza_applications_count' => $this->edition->goza_applications_count ?? 0,
            'vendor_evaluations_count' => $this->edition->vendor_evaluations_count ?? 0,
            'update_url' => route('festival-editions.update', $this->edition),
        ];
    }
}
