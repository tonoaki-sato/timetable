<?php

namespace App\Presenters;

use App\Enums\SiteMapType;
use App\Models\SiteMap;

class SiteMapPresenter
{
    public function __construct(
        protected SiteMap $siteMap
    ) {}

    public function mapTypeEnum(): SiteMapType
    {
        return $this->siteMap->mapTypeEnum();
    }

    public function typeLabel(): string
    {
        return $this->mapTypeEnum()->label();
    }

    public function typeShortLabel(): string
    {
        return $this->mapTypeEnum()->shortLabel();
    }

    public function typeIcon(): string
    {
        return $this->mapTypeEnum()->icon();
    }

    public function typeBadgeClasses(): string
    {
        return $this->mapTypeEnum()->badgeClasses();
    }

    public function editionLabel(): string
    {
        $edition = $this->siteMap->festivalEdition;
        if ($edition === null) {
            return '未設定';
        }

        return (string) ($edition->name ?: "{$edition->year}年");
    }

    public function baseMapLabel(): string
    {
        return (string) ($this->siteMap->siteBaseMap?->name ?? '未設定');
    }

    public function pdfFileName(): string
    {
        $editionTitle = $this->siteMap->festivalEdition?->name ?: 'site_map';
        $raw = "{$editionTitle}_{$this->siteMap->title}";
        $sanitized = preg_replace('/[\\\\\\/\\:\\*\\?\\"\\<\\>\\|]+/u', '_', $raw) ?? 'site_map';

        return trim($sanitized, " \t\n\r\0\x0B_").'.pdf';
    }
}
