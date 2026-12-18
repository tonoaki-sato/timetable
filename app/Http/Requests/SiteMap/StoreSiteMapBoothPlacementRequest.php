<?php

namespace App\Http\Requests\SiteMap;

use App\Enums\SiteMapPlacementColor;
use App\Enums\SiteMapShape;
use App\Enums\SiteMapType;
use App\Models\BoothFacilityMaster;
use App\Models\SiteMap;
use App\Repositories\Contracts\SiteMapPlacementRepositoryInterface;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Override;

class StoreSiteMapBoothPlacementRequest extends AbstractSiteMapObjectRequest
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
        $codeRules = ['nullable', 'string', 'max:30'];
        if ($siteMap instanceof SiteMap) {
            $codeRules[] = Rule::unique('site_map_placements', 'code')
                ->where('site_map_id', $siteMap->id);
        }

        return [
            'booth_facility_master_id' => ['required', 'integer', 'exists:booth_facility_masters,id'],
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
            'pos_x' => ['required', 'numeric'],
            'pos_y' => ['required', 'numeric'],
            'width' => ['nullable', 'numeric', 'min:1'],
            'height' => ['nullable', 'numeric', 'min:1'],
            'rotation' => ['nullable', 'integer'],
            'is_rotation_locked' => ['nullable', 'boolean'],
            'show_hygiene_circle' => ['nullable', 'boolean'],
            'arc_start_angle' => ['nullable', 'integer'],
            'arc_end_angle' => ['nullable', 'integer'],
        ];
    }

    #[Override]
    public function withValidator(Validator $validator): void
    {
        parent::withValidator($validator);

        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $siteMap = $this->route('siteMap');
            $masterId = $this->input('booth_facility_master_id');

            if (! $siteMap instanceof SiteMap || $masterId === null) {
                return;
            }

            $master = BoothFacilityMaster::find((int) $masterId);
            if ($master === null || (int) $master->festival_edition_id !== (int) $siteMap->festival_edition_id) {
                $validator->errors()->add('booth_facility_master_id', '指定されたブース・設備マスターはこの図面の開催年次に属していません。');

                return;
            }

            $exists = app(SiteMapPlacementRepositoryInterface::class)
                ->existsForSiteMapAndMaster((int) $siteMap->id, (int) $master->id);

            if ($exists) {
                $validator->errors()->add('booth_facility_master_id', "「{$master->presenter()->displayName()}」は既にこの図面へ配置済みです。");
            }
        });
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
