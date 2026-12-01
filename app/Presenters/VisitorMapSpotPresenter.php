<?php

namespace App\Presenters;

use App\Enums\VisitorMap\VisitorMapSection;
use App\Models\VisitorMapSpot;

class VisitorMapSpotPresenter
{
    public function __construct(
        protected VisitorMapSpot $spot,
    ) {}

    public function effectiveLabel(): string
    {
        $label = trim((string) $this->spot->label_text);

        return $label !== '' ? $label : (string) $this->spot->name;
    }

    public function sectionShortLabel(): string
    {
        return ($this->spot->map_section ?? VisitorMapSection::North)->shortLabel();
    }

    public function cardDescription(): string
    {
        if ($this->spot->is_cancelled) {
            return '【当日休止】';
        }

        $desc = trim((string) $this->spot->description);
        if ($desc !== '') {
            return $desc;
        }

        $sub = trim((string) $this->spot->sub_category);

        return $sub !== '' ? $sub : '出店・展示コーナー';
    }
}
