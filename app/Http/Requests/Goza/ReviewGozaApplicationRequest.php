<?php

namespace App\Http\Requests\Goza;

use App\Enums\Goza\GozaApplicationStatus;
use App\Enums\Goza\GozaNotificationStatus;
use App\Models\GozaApplication;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReviewGozaApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $application = $this->route('application');

        return $application instanceof GozaApplication
            ? ($this->user()?->can('review', $application) ?? false)
            : ($this->user()?->can('review', GozaApplication::class) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'priority_rank' => ['nullable', 'integer', 'min:1', 'max:5'],
            'status' => ['required', Rule::enum(GozaApplicationStatus::class)],
            'is_confirmed' => ['boolean'],
            'notification_status' => ['required', Rule::enum(GozaNotificationStatus::class)],
            'consultation_memo' => ['nullable', 'string', 'max:2000'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'priority_rank' => $this->input('priority_rank') === '' ? null : $this->input('priority_rank'),
            'is_confirmed' => $this->boolean('is_confirmed'),
        ]);
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'priority_rank' => '優先ランク',
            'status' => '審査ステータス',
            'is_confirmed' => '確認済みフラグ',
            'notification_status' => '結果通知ステータス',
        ];
    }
}
