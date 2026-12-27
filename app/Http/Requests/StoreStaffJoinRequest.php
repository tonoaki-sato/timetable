<?php

namespace App\Http\Requests;

use App\Rules\NoHtmlTags;
use App\Support\StaffNameNormalizer;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreStaffJoinRequest extends FormRequest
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
        if (is_string($this->input('kana'))) {
            $updates['kana'] = StaffNameNormalizer::formatKana($this->input('kana')) ?? '';
        }
        if ($updates !== []) {
            $this->merge($updates);
        }
    }

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', new NoHtmlTags],
            'kana' => ['required', 'string', 'max:255', new NoHtmlTags],
        ];
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'お名前（氏名）',
            'kana' => 'フリガナ',
        ];
    }
}
