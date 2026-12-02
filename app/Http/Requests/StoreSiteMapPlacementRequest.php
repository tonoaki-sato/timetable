<?php

namespace App\Http\Requests;

use App\Models\LayoutItem;
use App\Models\SiteBaseMap;
use App\Models\SiteMapIconDefinition;
use App\Models\SiteMapPlacement;
use App\Models\Timetable;
use App\Services\SiteMap\SiteMapPlacementResolver;
use App\Services\SiteMapService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreSiteMapPlacementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', SiteBaseMap::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'shape_type' => ['required_without:layout_item_id', 'nullable', 'string', 'max:50'],
            'display_text' => ['nullable', 'string', 'max:255'],
            'font_size' => ['nullable', 'numeric', 'min:2', 'max:36'],
            'color_theme' => ['nullable', 'string', 'max:30'],
            'pos_x' => ['required', 'numeric'],
            'pos_y' => ['required', 'numeric'],
            'width' => ['nullable', 'numeric', 'min:1'],
            'height' => ['nullable', 'numeric', 'min:1'],
            'rotation' => ['nullable', 'integer'],
            'is_rotation_locked' => ['nullable', 'boolean'],
            'show_hygiene_circle' => ['nullable', 'boolean'],
            'arc_start_angle' => ['nullable', 'integer'],
            'arc_end_angle' => ['nullable', 'integer'],
            'z_index' => ['nullable', 'integer'],
            'layout_item_id' => ['nullable', 'integer', 'exists:layout_items,id'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * Configure the validator instance.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $timetable = $this->route('timetable');
            if (! $timetable instanceof Timetable) {
                return;
            }

            $layoutItemId = $this->input('layout_item_id');
            if (! empty($layoutItemId)) {
                $item = LayoutItem::with('layoutMap')->find((int) $layoutItemId);
                if (! $item || $item->layoutMap?->timetable_id !== $timetable->id) {
                    $validator->errors()->add('layout_item_id', '指定された配置台帳アイテムはこの運行日に属していません。');

                    return;
                }

                $activeBaseMap = app(SiteMapService::class)->getActiveBaseMap($timetable);
                $alreadyPlaced = SiteMapPlacement::query()
                    ->where('timetable_id', $timetable->id)
                    ->where('site_base_map_id', $activeBaseMap->id)
                    ->where('layout_item_id', $item->id)
                    ->exists();

                if ($alreadyPlaced) {
                    $validator->errors()->add('layout_item_id', "「{$item->code}」は既にこの白地図へ配置済みです。");
                }

                return;
            }

            $shapeType = (string) $this->input('shape_type', '');
            $iconDef = SiteMapIconDefinition::where('icon_key', $shapeType)->first();
            $resolver = app(SiteMapPlacementResolver::class);

            if (! $resolver->isAuxiliaryShape($shapeType, $iconDef)) {
                $validator->errors()->add(
                    'shape_type',
                    'ブースや設備は配置台帳から登録・配置してください（図面上に直接置けるのは注記・フリーエリア・カスタム画像のみです）。'
                );
            }
        });
    }
}
