<?php

namespace App\Http\Requests\SiteMap;

use App\Enums\SiteMapPlacementColor;
use App\Enums\SiteMapType;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Override;

class BulkUpdateSiteMapBoothPlacementsRequest extends AbstractSiteMapObjectRequest
{
    #[Override]
    protected function expectedMapType(): SiteMapType
    {
        return SiteMapType::BoothFacility;
    }

    protected function prepareForValidation(): void
    {
        $items = $this->input('items');
        if (! is_array($items)) {
            return;
        }

        $normalized = array_map(static function (mixed $item): mixed {
            if (! is_array($item) || ! array_key_exists('color_override', $item)) {
                return $item;
            }

            $raw = $item['color_override'];
            $item['color_override'] = SiteMapPlacementColor::normalizeOverride(is_string($raw) ? $raw : null);

            return $item;
        }, $items);

        $this->merge(['items' => $normalized]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['required', 'integer'],
            'items.*.color_override' => [
                'nullable',
                'string',
                'max:20',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! SiteMapPlacementColor::isValidOverride(is_string($value) ? $value : null)) {
                        $fail('枠・文字色の指定が不正です。');
                    }
                },
            ],
            'items.*.pos_x' => ['nullable', 'numeric'],
            'items.*.pos_y' => ['nullable', 'numeric'],
            'items.*.width' => ['nullable', 'numeric', 'min:1'],
            'items.*.height' => ['nullable', 'numeric', 'min:1'],
            'items.*.rotation' => ['nullable', 'integer'],
            'items.*.is_rotation_locked' => ['nullable', 'boolean'],
            'items.*.show_hygiene_circle' => ['nullable', 'boolean'],
            'items.*.arc_start_angle' => ['nullable', 'integer'],
            'items.*.arc_end_angle' => ['nullable', 'integer'],
        ];
    }
}
