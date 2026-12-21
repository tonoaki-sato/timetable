<?php

namespace App\Http\Requests\Goza;

use App\Enums\Goza\GozaAttendanceStatus;
use App\Enums\Goza\GozaRentalItemRole;
use App\Models\GozaDayCheckin;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BulkUpdateGozaCheckinsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', GozaDayCheckin::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $rawRecords = $this->input('records', []);
        $normalizedRecords = [];
        if (is_array($rawRecords)) {
            foreach ($rawRecords as $key => $record) {
                if (! is_array($record)) {
                    continue;
                }
                $record['payment_completed'] = filter_var($record['payment_completed'] ?? false, FILTER_VALIDATE_BOOLEAN);
                $normalizedRecords[$key] = $record;
            }
        }

        $rawSales = $this->input('item_sales', []);
        $normalizedSales = [];
        if (is_array($rawSales)) {
            foreach ($rawSales as $sale) {
                if (! is_array($sale)) {
                    continue;
                }
                $itemId = $sale['goza_rental_item_id'] ?? null;
                $qty = $sale['quantity'] ?? null;
                if (($itemId === null || $itemId === '') && ($qty === null || $qty === '')) {
                    continue;
                }
                $normalizedSales[] = $sale;
            }
        }

        $this->merge([
            'records' => $normalizedRecords,
            'item_sales' => $normalizedSales,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'records' => ['array'],
            'records.*.goza_application_id' => ['required', 'integer', 'exists:goza_applications,id'],
            'records.*.attendance_status' => ['required', Rule::enum(GozaAttendanceStatus::class)],
            'records.*.payment_completed' => ['boolean'],
            'records.*.collected_amount' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'records.*.notes' => ['nullable', 'string', 'max:1000'],

            'item_sales' => ['nullable', 'array'],
            'item_sales.*.id' => ['nullable', 'integer', 'exists:goza_day_item_sales,id'],
            'item_sales.*.goza_application_id' => ['nullable', 'integer', 'exists:goza_applications,id'],
            'item_sales.*.goza_rental_item_id' => [
                'required',
                'integer',
                Rule::exists('goza_rental_items', 'id')->where('item_role', GozaRentalItemRole::Consumable->value),
            ],
            'item_sales.*.quantity' => ['required', 'integer', 'min:1', 'max:500'],
            'item_sales.*.notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'records.*.goza_application_id' => '対象申込',
            'records.*.attendance_status' => '当日出欠',
            'records.*.payment_completed' => '集金完了',
            'records.*.collected_amount' => '当日集金額',
            'records.*.notes' => '備考',
            'item_sales.*.goza_application_id' => '購入出店者',
            'item_sales.*.goza_rental_item_id' => '当日販売品目',
            'item_sales.*.quantity' => '販売数量',
            'item_sales.*.notes' => '販売備考',
        ];
    }
}
