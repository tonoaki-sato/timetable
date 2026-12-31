<?php

namespace Tests\Feature;

use App\Models\Staff;
use App\Models\User;
use Database\Seeders\StaffSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class SeederSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_seeder_has_no_hardcoded_access_tokens_and_generates_unique_tokens_idempotently(): void
    {
        $source = (string) file_get_contents(database_path('seeders/StaffSeeder.php'));
        $this->assertDoesNotMatchRegularExpression("/'access_token'\\s*=>/", $source);

        $this->seed(StaffSeeder::class);

        $staffList = Staff::orderBy('id')->get();
        $this->assertGreaterThan(0, $staffList->count());

        $initialTokens = [];
        foreach ($staffList as $staff) {
            $this->assertSame(32, strlen($staff->access_token));
            $initialTokens[$staff->id] = $staff->access_token;
        }
        $this->assertCount($staffList->count(), array_unique($initialTokens));

        // 再実行時に既存トークンが上書きされず保持されること
        $this->seed(StaffSeeder::class);

        foreach (Staff::orderBy('id')->get() as $staff) {
            $this->assertSame($initialTokens[$staff->id], $staff->access_token);
        }
    }

    public function test_user_seeder_rejects_weak_or_default_credentials_in_production(): void
    {
        $originalEmail = config('festival.seed_admin.email');
        $originalPassword = config('festival.seed_admin.password');
        $originalEnv = $this->app['env'];

        try {
            $this->app['env'] = 'production';

            // 1. デフォルト/弱いパスワードを拒否
            config()->set('festival.seed_admin.email', 'prod-admin@example.org');
            config()->set('festival.seed_admin.password', 'password');
            $threw = false;
            try {
                app(UserSeeder::class)->run();
            } catch (RuntimeException $e) {
                $threw = true;
                $this->assertStringContainsString('SEED_ADMIN_PASSWORD', $e->getMessage());
            }
            $this->assertTrue($threw, 'Weak password in production must throw RuntimeException.');

            // 2. 短いパスワードを拒否
            config()->set('festival.seed_admin.password', 'short123');
            $threw = false;
            try {
                app(UserSeeder::class)->run();
            } catch (RuntimeException $e) {
                $threw = true;
                $this->assertStringContainsString('SEED_ADMIN_PASSWORD', $e->getMessage());
            }
            $this->assertTrue($threw, 'Short password in production must throw RuntimeException.');

            // 3. 既定メールアドレス (admin@example.com) を拒否
            config()->set('festival.seed_admin.email', 'admin@example.com');
            config()->set('festival.seed_admin.password', 'StrongProdPass!2026');
            $threw = false;
            try {
                app(UserSeeder::class)->run();
            } catch (RuntimeException $e) {
                $threw = true;
                $this->assertStringContainsString('SEED_ADMIN_EMAIL', $e->getMessage());
            }
            $this->assertTrue($threw, 'Default admin email in production must throw RuntimeException.');

            // 4. 安全なメールアドレス＋12文字以上のパスワードは正常作成
            config()->set('festival.seed_admin.email', 'prod-admin@example.org');
            config()->set('festival.seed_admin.password', 'StrongProdPass!2026');
            app(UserSeeder::class)->run();

            $admin = User::where('email', 'prod-admin@example.org')->first();
            $this->assertNotNull($admin);
            $this->assertTrue($admin->isAdmin());
            $this->assertTrue($admin->is_active);
            $this->assertTrue(Hash::check('StrongProdPass!2026', $admin->password));
        } finally {
            $this->app['env'] = $originalEnv;
            config()->set('festival.seed_admin.email', $originalEmail);
            config()->set('festival.seed_admin.password', $originalPassword);
        }
    }

    public function test_seeders_and_seeder_tests_contain_no_real_phone_numbers_or_non_reserved_emails(): void
    {
        $targets = array_merge(
            glob(database_path('seeders/*.php')) ?: [],
            glob(base_path('tests/Feature/*SeederTest.php')) ?: [],
        );

        $this->assertNotEmpty($targets);

        $phoneViolations = [];
        $emailViolations = [];

        foreach ($targets as $file) {
            $source = (string) file_get_contents($file);

            if (preg_match_all('/\b0[789]0-?(?!0000)\d{4}-?\d{4}\b/', $source, $phoneMatches)) {
                $phoneViolations[basename($file)] = $phoneMatches[0];
            }

            if (preg_match_all(
                '/[A-Za-z0-9._%+\-]+@(?!example\.(?:com|org|net|test)\b)[A-Za-z0-9.\-]+\.[A-Za-z]{2,}/i',
                $source,
                $emailMatches,
            )) {
                $emailViolations[basename($file)] = $emailMatches[0];
            }
        }

        $this->assertSame([], $phoneViolations, 'Real mobile phone numbers must not be committed in seeders/tests.');
        $this->assertSame([], $emailViolations, 'Non-reserved email addresses must not be committed in seeders/tests.');
    }
}
