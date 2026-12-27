<?php

namespace App\Http\Requests;

use App\Enums\StaffAttribute;
use App\Models\Staff;
use App\Rules\NoHtmlTags;
use App\Support\StaffNameNormalizer;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStaffRequest extends FormRequest
{
    /**
     * バリデーション前の入力整形（空白・フリガナの表記ゆれ正規化）
     */
    protected function prepareForValidation(): void
    {
        $updates = [];
        if (is_string($this->input('name'))) {
            $updates['name'] = StaffNameNormalizer::formatName($this->input('name'));
        }
        if ($this->has('kana')) {
            $kana = $this->input('kana');
            $updates['kana'] = is_string($kana) ? StaffNameNormalizer::formatKana($kana) : null;
        }
        if ($updates !== []) {
            $this->merge($updates);
        }
    }

    /**
     * 認可判定
     */
    public function authorize(): bool
    {
        $staff = $this->route('staff');

        return $staff instanceof Staff
            ? ($this->user()?->can('update', $staff) ?? false)
            : false;
    }

    /**
     * バリデーションルール
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', new NoHtmlTags],
            'kana' => ['nullable', 'string', 'max:255', new NoHtmlTags],
            'affiliation' => ['nullable', 'string', 'max:100'],
            'staff_attribute' => ['nullable', 'string', Rule::in(StaffAttribute::values())],
            'is_active' => ['nullable', 'boolean'],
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
            'name' => '氏名',
            'kana' => 'フリガナ',
            'affiliation' => '所属団体・地域会等',
            'staff_attribute' => '属性',
            'is_active' => '稼働可能フラグ',
        ];
    }
}
