<?php

namespace App\Http\Requests;

use App\Models\FeatureSetting;
use Carbon\Carbon;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateFeatureSettingRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('update', FeatureSetting::class) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $featureKey = (string) $this->route('featureKey');
        $isSelfRegistrationEnabled = $featureKey === FeatureSetting::FEATURE_STAFF_SELF_REGISTRATION
            && $this->boolean('is_enabled');

        $closedAtRules = ['nullable', 'date', 'after_or_equal:opened_at'];

        if ($isSelfRegistrationEnabled) {
            $maxWindowDays = max(1, (int) config('security.self_registration.max_window_days', 30));
            $closedAtRules = [
                'required',
                'date',
                'after:now',
                'after_or_equal:opened_at',
                function (string $attribute, mixed $value, Closure $fail) use ($maxWindowDays): void {
                    if (! is_string($value) || trim($value) === '') {
                        return;
                    }

                    $closedAt = Carbon::parse($value, 'Asia/Tokyo');
                    $openedAtInput = $this->input('opened_at');
                    $windowStart = (is_string($openedAtInput) && trim($openedAtInput) !== '')
                        ? Carbon::parse($openedAtInput, 'Asia/Tokyo')
                        : Carbon::now('Asia/Tokyo');

                    if ($closedAt->gt($windowStart->copy()->addDays($maxWindowDays))) {
                        $fail("受付終了日時は開始日時（未指定時は現在）から {$maxWindowDays} 日以内に設定してください。");
                    }
                },
            ];
        }

        return [
            'is_enabled' => ['required', 'boolean'],
            'opened_at' => ['nullable', 'date'],
            'closed_at' => $closedAtRules,
            'notice_message' => ['nullable', 'string', 'max:1000'],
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
            'is_enabled' => '有効/無効',
            'opened_at' => '利用可能開始日時',
            'closed_at' => '利用可能終了日時',
            'notice_message' => '案内メッセージ',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'closed_at.required' => 'スタッフセルフ登録を有効にする場合は、受付終了日時の指定が必須です。',
            'closed_at.after' => '受付終了日時は現在時刻より未来の日時を指定してください。',
        ];
    }
}
