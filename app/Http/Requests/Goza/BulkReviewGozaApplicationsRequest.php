<?php

namespace App\Http\Requests\Goza;

use App\Enums\Goza\GozaApplicationStatus;
use App\Enums\Goza\GozaNotificationStatus;
use App\Models\GozaApplication;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class BulkReviewGozaApplicationsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('review', GozaApplication::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'apply_status' => $this->boolean('apply_status'),
            'apply_notification_status' => $this->boolean('apply_notification_status'),
            'apply_is_confirmed' => $this->boolean('apply_is_confirmed'),
            'is_confirmed' => $this->boolean('is_confirmed'),
            'apply_priority_rank' => $this->boolean('apply_priority_rank'),
            'priority_rank' => $this->input('priority_rank') === '' ? null : $this->input('priority_rank'),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'application_ids' => ['required', 'array', 'min:1', 'max:200'],
            'application_ids.*' => ['integer', 'exists:goza_applications,id'],
            'apply_status' => ['boolean'],
            'status' => ['required_if:apply_status,true', 'nullable', Rule::enum(GozaApplicationStatus::class)],
            'apply_notification_status' => ['boolean'],
            'notification_status' => ['required_if:apply_notification_status,true', 'nullable', Rule::enum(GozaNotificationStatus::class)],
            'apply_is_confirmed' => ['boolean'],
            'is_confirmed' => ['boolean'],
            'apply_priority_rank' => ['boolean'],
            'priority_rank' => ['nullable', 'integer', 'min:1', 'max:5'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $hasAnyField = $this->boolean('apply_status')
                    || $this->boolean('apply_notification_status')
                    || $this->boolean('apply_is_confirmed')
                    || $this->boolean('apply_priority_rank');

                if (! $hasAnyField) {
                    $validator->errors()->add('apply_status', '一括更新する項目を1つ以上選択してください。');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'application_ids' => '対象申込',
            'status' => '審査・当落ステータス',
            'notification_status' => '結果通知ステータス',
            'is_confirmed' => '確認済みフラグ',
            'priority_rank' => '優先ランク',
        ];
    }
}
