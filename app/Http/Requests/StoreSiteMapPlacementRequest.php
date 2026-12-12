<?php

namespace App\Http\Requests;

use App\Enums\SiteMapShape;
use App\Models\BoothFacilityMaster;
use App\Models\SiteMapPlacement;
use App\Models\Timetable;
use App\Repositories\Contracts\SiteBaseMapRepositoryInterface;
use App\Repositories\Contracts\SiteMapPlacementRepositoryInterface;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreSiteMapPlacementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', SiteMapPlacement::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'booth_facility_master_id' => ['required', 'integer', 'exists:booth_facility_masters,id'],
            'shape' => ['nullable', Rule::enum(SiteMapShape::class)],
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

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $timetable = $this->route('timetable');
            $masterId = $this->input('booth_facility_master_id');

            if (! $timetable instanceof Timetable || $masterId === null) {
                return;
            }

            $master = BoothFacilityMaster::find((int) $masterId);
            if ($master === null || (int) $master->timetable_id !== (int) $timetable->id) {
                $validator->errors()->add('booth_facility_master_id', '指定されたブース・設備マスターはこの運行日に属していません。');

                return;
            }

            $baseMap = app(SiteBaseMapRepositoryInterface::class)->resolveForTimetable($timetable);
            $exists = app(SiteMapPlacementRepositoryInterface::class)
                ->existsForBaseMapAndMaster((int) $baseMap->id, (int) $master->id);

            if ($exists) {
                $validator->errors()->add('booth_facility_master_id', "「{$master->code}」は既に現在の白地図へ配置済みです。");
            }
        });
    }
}
