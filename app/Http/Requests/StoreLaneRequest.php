<?php

namespace App\Http\Requests;

use App\Enums\LaneType;
use App\Models\Lane;
use App\Presenters\LanePresenter;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLaneRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create', Lane::class) ?? false;
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $name = $this->input('name');
        $laneType = $this->input('lane_type');
        $icon = $this->input('icon');
        $description = $this->input('description');
        $parentLaneId = $this->input('parent_lane_id');

        $this->merge([
            'parent_lane_id' => ($parentLaneId === '' || $parentLaneId === null) ? null : (int) $parentLaneId,
            'name' => is_string($name) ? trim($name) : $name,
            'lane_type' => (is_string($laneType) && trim($laneType) !== '') ? trim($laneType) : LaneType::FullDay->value,
            'is_headquarters' => $this->boolean('is_headquarters'),
            'icon' => (is_string($icon) && trim($icon) === '') ? null : (is_string($icon) ? trim($icon) : $icon),
            'description' => (is_string($description) && trim($description) === '') ? null : $description,
            'is_active' => $this->has('is_active') ? $this->boolean('is_active') : true,
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'parent_lane_id' => ['nullable', 'integer', 'exists:lanes,id'],
            'name' => ['required', 'string', 'max:100', 'unique:lanes,name'],
            'lane_type' => ['required', 'string', Rule::in(LaneType::values())],
            'is_headquarters' => ['sometimes', 'boolean'],
            'color' => ['required', 'string', Rule::in(array_keys(LanePresenter::COLOR_OPTIONS))],
            'icon' => ['nullable', 'string', 'max:50'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * 属性名の日本語化
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'parent_lane_id' => '統括親班',
            'name' => '班名',
            'lane_type' => '稼働区分',
            'is_headquarters' => '本部（応援派遣元）設定',
            'color' => 'テーマカラー',
            'icon' => 'アイコン',
            'description' => '標準役割概要',
            'is_active' => '有効フラグ',
        ];
    }
}
