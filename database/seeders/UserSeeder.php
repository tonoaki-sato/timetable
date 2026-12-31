<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $email = trim((string) config('festival.seed_admin.email', 'admin@example.com'));
        $name = (string) config('festival.seed_admin.name', 'システム管理者');
        $password = (string) config('festival.seed_admin.password', 'password');

        if (app()->isProduction()) {
            if ($email === '' || strtolower($email) === 'admin@example.com') {
                throw new RuntimeException('本番環境では SEED_ADMIN_EMAIL に有効な管理者メールアドレスを設定してください。');
            }

            if (trim($password) === ''
                || in_array(strtolower(trim($password)), ['password', 'admin', '12345678', '1234567890'], true)
                || mb_strlen($password) < 12
            ) {
                throw new RuntimeException('本番環境では SEED_ADMIN_PASSWORD に12文字以上の安全なパスワードを設定してください。');
            }
        }

        // 1. システム管理者アカウント（認証情報は環境変数で上書き可能）
        User::updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => Hash::make($password),
                'role' => UserRole::Admin->value,
                'is_active' => true,
            ]
        );
    }
}
