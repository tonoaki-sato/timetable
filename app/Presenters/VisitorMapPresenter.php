<?php

namespace App\Presenters;

use App\Enums\VisitorMap\VisitorBaseMapSource;
use App\Enums\VisitorMap\VisitorMapLayoutTemplate;
use App\Enums\VisitorMap\VisitorMapPaperSize;
use App\Enums\VisitorMap\VisitorMapStatus;
use App\Enums\VisitorMap\VisitorMapThemeStyle;
use App\Models\VisitorMap;

class VisitorMapPresenter
{
    public function __construct(
        protected VisitorMap $visitorMap,
    ) {}

    public function statusLabel(): string
    {
        return ($this->visitorMap->status ?? VisitorMapStatus::Draft)->label();
    }

    public function statusBadgeClasses(): string
    {
        return ($this->visitorMap->status ?? VisitorMapStatus::Draft)->badgeClasses();
    }

    public function layoutLabel(): string
    {
        return ($this->visitorMap->layout_template ?? VisitorMapLayoutTemplate::TwoSideSplit)->label();
    }

    public function paperSizeLabel(): string
    {
        return ($this->visitorMap->paper_size ?? VisitorMapPaperSize::A3)->label();
    }

    public function themeStyleLabel(): string
    {
        return ($this->visitorMap->theme_style ?? VisitorMapThemeStyle::ShukubaEdo)->label();
    }

    public function baseMapSourceLabel(): string
    {
        return ($this->visitorMap->base_map_source ?? VisitorBaseMapSource::Builtin)->label();
    }

    public function mascotSummaryLabel(): string
    {
        $hasNorthCustom = ! empty($this->visitorMap->north_emblem_path);
        $hasSouthCustom = ! empty($this->visitorMap->south_emblem_path);

        if ($hasNorthCustom || $hasSouthCustom) {
            return '宿場ちゃん/宿場くん (画像差替あり)';
        }

        return '宿場ちゃん(北) / 宿場くん(南)';
    }

    public function northBaseMapUrl(): string
    {
        if ($this->visitorMap->base_map_source === VisitorBaseMapSource::CustomUpload && ! empty($this->visitorMap->custom_base_map_path)) {
            return $this->customAssetUrl('north-base', (string) $this->visitorMap->custom_base_map_path);
        }

        return asset('maps/visitor/hodogaya_shukuba_north.svg');
    }

    public function southBaseMapUrl(): string
    {
        if ($this->visitorMap->base_map_source === VisitorBaseMapSource::CustomUpload) {
            if (! empty($this->visitorMap->custom_south_base_map_path)) {
                return $this->customAssetUrl('south-base', (string) $this->visitorMap->custom_south_base_map_path);
            }
            if (! empty($this->visitorMap->custom_base_map_path)) {
                return $this->customAssetUrl('south-base', (string) $this->visitorMap->custom_base_map_path);
            }
        }

        return asset('maps/visitor/hodogaya_shukuba_south.svg');
    }

    public function northEmblemUrl(): string
    {
        return ! empty($this->visitorMap->north_emblem_path)
            ? $this->customAssetUrl('north-emblem', (string) $this->visitorMap->north_emblem_path)
            : asset('maps/visitor/mascots/shukuba_chan.svg');
    }

    public function southEmblemUrl(): string
    {
        return ! empty($this->visitorMap->south_emblem_path)
            ? $this->customAssetUrl('south-emblem', (string) $this->visitorMap->south_emblem_path)
            : asset('maps/visitor/mascots/shukuba_kun.svg');
    }

    protected function customAssetUrl(string $slot, string $relativePath): string
    {
        return route('visitor-maps.assets.show', [
            'visitorMap' => $this->visitorMap,
            'slot' => $slot,
            'v' => substr(sha1($relativePath), 0, 10),
        ]);
    }

    /**
     * 一覧画面編集モーダル用ペイロード
     *
     * @return array<string, mixed>
     */
    public function toModalPayload(): array
    {
        return [
            'id' => $this->visitorMap->id,
            'festival_edition_id' => $this->visitorMap->festival_edition_id,
            'title' => $this->visitorMap->title,
            'subtitle' => $this->visitorMap->subtitle,
            'status' => ($this->visitorMap->status ?? VisitorMapStatus::Draft)->value,
            'layout_template' => ($this->visitorMap->layout_template ?? VisitorMapLayoutTemplate::TwoSideSplit)->value,
            'paper_size' => ($this->visitorMap->paper_size ?? VisitorMapPaperSize::A3)->value,
            'theme_style' => ($this->visitorMap->theme_style ?? VisitorMapThemeStyle::ShukubaEdo)->value,
            'theme_bg_color' => $this->visitorMap->theme_bg_color ?: '#F9F2E2',
            'base_map_source' => ($this->visitorMap->base_map_source ?? VisitorBaseMapSource::Builtin)->value,
            'show_legend' => (bool) $this->visitorMap->show_legend,
            'footer_note' => $this->visitorMap->footer_note,
            'credit_text' => $this->visitorMap->credit_text,
            'update_url' => route('visitor-maps.update', $this->visitorMap),
        ];
    }
}
