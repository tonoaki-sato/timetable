<?php

namespace App\Http\Requests\Goza;

use App\Enums\Goza\GozaAttendanceStatus;
use App\Models\GozaDayCheckin;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateGozaCheckinRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', GozaDayCheckin::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'payment_completed' => $this->boolean('payment_completed'),
            'permit_issued' => $this->boolean('permit_issued'),
            'base_garbage_bags_issued' => $this->boolean('base_garbage_bags_issued'),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'attendance_status' => ['required', Rule::enum(GozaAttendanceStatus::class)],
            'payment_completed' => ['boolean'],
            'collected_amount' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'permit_issued' => ['boolean'],
            'base_garbage_bags_issued' => ['boolean'],
            'extra_bag_45l_qty' => ['nullable', 'integer', 'min:0', 'max:500'],
            'extra_bag_70l_qty' => ['nullable', 'integer', 'min:0', 'max:500'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'attendance_status' => '出欠ステータス',
            'payment_completed' => '集金完了',
            'collected_amount' => '集金額',
            'permit_issued' => '許可証交付済',
            'base_garbage_bags_issued' => '基本ゴミ袋支給済',
            'extra_bag_45l_qty' => '追加ゴミ袋（45L）枚数',
            'extra_bag_70l_qty' => '追加ゴミ袋（70L）枚数',
            'notes' => '受付備考',
        ];
    }
}
