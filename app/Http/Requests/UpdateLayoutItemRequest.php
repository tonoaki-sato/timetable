<?php

namespace App\Http\Requests;

use App\Enums\Goza\GozaFireUsageType;
use App\Enums\LayoutItemStatus;
use App\Enums\LayoutItemType;
use App\Models\LayoutItem;
use App\Models\LayoutMap;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateLayoutItemRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('update', LayoutMap::class) ?? false;
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        if ($this->has('code')) {
            $this->merge([
                'code' => strtoupper(trim((string) $this->input('code'))),
            ]);
        }

        if ($this->input('layout_area_id') === '') {
            $this->merge(['layout_area_id' => null]);
        }

        if ($this->input('vendor_id') === '') {
            $this->merge(['vendor_id' => null]);
        }

        if ($this->input('goza_application_id') === '') {
            $this->merge(['goza_application_id' => null]);
        }

        if ($this->input('booth_units') === '') {
            $this->merge(['booth_units' => null]);
        }

        if ($this->input('fire_usage_type') === '') {
            $this->merge(['fire_usage_type' => null]);
        }

        $this->merge([
            'is_own_storefront' => $this->boolean('is_own_storefront'),
            'has_in_store_handwash' => $this->boolean('has_in_store_handwash'),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $item = $this->route('item');
        $currentAreaId = $item instanceof LayoutItem ? $item->layout_area_id : null;
        $layoutMapId = $item instanceof LayoutItem ? $item->layout_map_id : null;

        $codeRules = ['sometimes', 'required', 'string', 'max:30'];
        if ($layoutMapId !== null) {
            $codeRules[] = Rule::unique('layout_items', 'code')
                ->where('layout_map_id', $layoutMapId)
                ->ignore($item->id);
        }

        return [
            'item_type' => ['sometimes', 'required', Rule::enum(LayoutItemType::class)],
            'code' => $codeRules,
            'layout_area_id' => [
                'nullable',
                'integer',
                Rule::exists('layout_areas', 'id')->where(function ($query) use ($currentAreaId): void {
                    $query->where(function ($sub) use ($currentAreaId): void {
                        $sub->where('is_active', true);
                        if ($currentAreaId !== null) {
                            $sub->orWhere('id', $currentAreaId);
                        }
                    });
                }),
            ],
            'name' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::enum(LayoutItemStatus::class)],
            'category' => ['nullable', 'string', 'max:50'],
            'booth_type' => ['nullable', 'string', 'max:50'],
            'vendor_id' => ['nullable', 'exists:vendors,id'],
            'goza_application_id' => ['nullable', 'integer', 'exists:goza_applications,id'],
            'booth_units' => ['nullable', 'numeric', 'min:0.5', 'max:20'],
            'fire_usage_type' => ['nullable', Rule::enum(GozaFireUsageType::class)],
            'is_own_storefront' => ['boolean'],
            'has_in_store_handwash' => ['boolean'],
            'location_description' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * バリデーションエラーメッセージのカスタマイズ
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'item_type' => '配置種別',
            'code' => '識別コード・コマ番号',
            'layout_area_id' => '所属エリア',
            'name' => '名称・ブース表示名',
            'status' => '配置状態',
            'category' => '区分・大分類',
            'booth_type' => 'ブース形態',
            'vendor_id' => '出展・出店者',
            'goza_application_id' => 'ござ市申込',
            'booth_units' => '配置コマ数',
            'fire_usage_type' => '火気区分',
            'is_own_storefront' => '商店街自店前',
            'has_in_store_handwash' => '店内手洗い設備あり',
            'location_description' => '近接店舗・設置場所の目安',
            'notes' => '内容・特記事項・メモ',
        ];
    }
}
