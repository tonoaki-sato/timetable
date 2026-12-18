<?php

namespace App\Presenters;

use App\Models\SiteMapCallout;

class SiteMapCalloutPresenter
{
    public function __construct(
        protected SiteMapCallout $callout
    ) {}

    /**
     * API・フロントエンド描画用のシリアライズ配列を生成
     *
     * @return array<string, mixed>
     */
    public function toApiArray(): array
    {
        $color = $this->callout->colorEnum();

        return [
            'id' => $this->callout->id,
            'site_map_id' => $this->callout->site_map_id,
            'target_placement_id' => $this->callout->target_placement_id,
            'target_cone_id' => $this->callout->target_cone_id,
            'target_barricade_id' => $this->callout->target_barricade_id,
            'target_route_id' => $this->callout->target_route_id,
            'target_point_id' => $this->callout->target_point_id,
            'show_leader' => (bool) $this->callout->show_leader,
            'anchor_x' => (float) $this->callout->anchor_x,
            'anchor_y' => (float) $this->callout->anchor_y,
            'box_x' => (float) $this->callout->box_x,
            'box_y' => (float) $this->callout->box_y,
            'box_width' => (float) $this->callout->box_width,
            'box_height' => (float) $this->callout->box_height,
            'title' => $this->callout->title,
            'body' => $this->callout->body,
            'color_theme' => $color->value,
            'border_hex' => $color->borderHex(),
            'bg_hex' => $color->bgHex(),
            'text_hex' => $color->textHex(),
            'font_size' => $this->callout->font_size !== null ? (float) $this->callout->font_size : null,
        ];
    }
}
