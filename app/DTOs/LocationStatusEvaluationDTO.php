<?php

namespace App\DTOs;

use App\Enums\LocationCurrentStatus;

class LocationStatusEvaluationDTO
{
    public function __construct(
        public LocationCurrentStatus $status,
        public string $detail,
    ) {}

    public function label(): string
    {
        return $this->status->label();
    }

    public function badgeClasses(): string
    {
        return $this->status->badgeClasses();
    }

    public function icon(): string
    {
        return $this->status->icon();
    }
}
