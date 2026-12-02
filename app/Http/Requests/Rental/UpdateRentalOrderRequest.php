<?php

namespace App\Http\Requests\Rental;

use App\Enums\RentalOrderStatus;
use App\Models\RentalOrder;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRentalOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', RentalOrder::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'festival_edition_id' => ['required', 'integer', 'exists:festival_editions,id'],
            'vendor_name' => ['required', 'string', 'max:120'],
            'status' => ['required', Rule::enum(RentalOrderStatus::class)],
            'tax_rate' => ['required', 'numeric', 'min:0', 'max:50'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'festival_edition_id' => '開催回次',
            'vendor_name' => '手配先レンタル会社',
            'status' => 'ステータス',
            'tax_rate' => '消費税率',
            'notes' => '全体条件・メモ',
        ];
    }
}
