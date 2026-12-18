<?php

namespace App\Http\Requests\SiteMap;

use App\Enums\SiteMapPlacementColor;
use App\Enums\SiteMapShape;
use App\Enums\SiteMapType;
use App\Models\SiteMap;
use App\Models\SiteMapPlacement;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;
use Override;

class UpdateSiteMapBoothPlacementRequest extends AbstractSiteMapObjectRequest
{
    #[Override]
    protected function expectedMapType(): SiteMapType
    {
        return SiteMapType::BoothFacility;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('code')) {
            $trimmed = strtoupper(trim((string) $this->input('code')));
            $this->merge(['code' => $trimmed === '' ? null : $trimmed]);
        }

        if ($this->has('color_override')) {
            $rawColor = $this->input('color_override');
            $this->merge([
                'color_override' => SiteMapPlacementColor::normalizeOverride(is_string($rawColor) ? $rawColor : null),
            ]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $siteMap = $this->route('siteMap');
        $placement = $this->route('placement');

        $codeRules = ['nullable', 'string', 'max:30'];
        if ($siteMap instanceof SiteMap) {
            $unique = Rule::unique('site_map_placements', 'code')
                ->where('site_map_id', $siteMap->id);
            if ($placement instanceof SiteMapPlacement) {
                $unique->ignore($placement->id);
            }
            $codeRules[] = $unique;
        }

        return [
            'code' => $codeRules,
            'shape' => ['nullable', Rule::enum(SiteMapShape::class)],
            'color_override' => [
                'nullable',
                'string',
                'max:20',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! SiteMapPlacementColor::isValidOverride(is_string($value) ? $value : null)) {
                        $fail('枠・文字色の指定が不正です。');
                    }
                },
            ],
            'label_override' => ['nullable', 'string', 'max:120'],
            'font_size' => ['nullable', 'numeric', 'min:2', 'max:36'],
            'pos_x' => ['nullable', 'numeric'],
            'pos_y' => ['nullable', 'numeric'],
            'width' => ['nullable', 'numeric', 'min:1'],
            'height' => ['nullable', 'numeric', 'min:1'],
            'rotation' => ['nullable', 'integer'],
            'is_rotation_locked' => ['nullable', 'boolean'],
            'show_hygiene_circle' => ['nullable', 'boolean'],
            'arc_start_angle' => ['nullable', 'integer'],
            'arc_end_angle' => ['nullable', 'integer'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'code' => '図面コード',
        ];
    }
}
