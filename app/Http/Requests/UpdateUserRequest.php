<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UpdateUserRequest extends FormRequest
{
    /**
     * 認可判定
     */
    public function authorize(): bool
    {
        /** @var User $targetUser */
        $targetUser = $this->route('user');

        return $this->user()?->can('update', $targetUser) ?? false;
    }

    /**
     * バリデーションルール
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var User $targetUser */
        $targetUser = $this->route('user');

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($targetUser->id)],
            'password' => ['nullable', 'string', Password::min(10)->letters()->numbers(), 'confirmed'],
        ];

        // 本人がパスワードを変更する場合は現在のパスワード再確認を必須化
        if ($targetUser->id === $this->user()?->id && $this->filled('password')) {
            $rules['current_password'] = ['required', 'string', 'current_password'];
        }

        // 管理者による他ユーザー編集時のみ権限ロールと有効状態の変更をバリデーション
        if ($this->user()?->isAdmin() && $targetUser->id !== $this->user()?->id) {
            $rules['role'] = ['required', 'string', Rule::enum(UserRole::class)];
            $rules['is_active'] = ['nullable', 'boolean'];
        }

        return $rules;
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
            'email' => 'メールアドレス',
            'current_password' => '現在のパスワード',
            'password' => 'パスワード',
            'role' => '権限ロール',
            'is_active' => 'アカウント有効状態',
        ];
    }
}
