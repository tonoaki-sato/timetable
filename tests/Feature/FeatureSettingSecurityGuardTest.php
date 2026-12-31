<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\FeatureSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FeatureSettingSecurityGuardTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create([
            'role' => UserRole::Admin->value,
            'is_active' => true,
        ]);
    }

    public function test_enabling_self_registration_requires_closed_at(): void
    {
        $response = $this->actingAs($this->admin)
            ->put(route('feature-settings.update', FeatureSetting::FEATURE_STAFF_SELF_REGISTRATION), [
                'is_enabled' => '1',
                'opened_at' => null,
                'closed_at' => null,
            ]);

        $response->assertSessionHasErrors(['closed_at']);
    }

    public function test_enabling_self_registration_rejects_window_exceeding_max_days(): void
    {
        config()->set('security.self_registration.max_window_days', 30);

        $response = $this->actingAs($this->admin)
            ->put(route('feature-settings.update', FeatureSetting::FEATURE_STAFF_SELF_REGISTRATION), [
                'is_enabled' => '1',
                'opened_at' => now()->format('Y-m-d H:i:s'),
                'closed_at' => now()->addDays(45)->format('Y-m-d H:i:s'),
            ]);

        $response->assertSessionHasErrors(['closed_at']);
    }

    public function test_disabling_self_registration_allows_null_closed_at(): void
    {
        $response = $this->actingAs($this->admin)
            ->put(route('feature-settings.update', FeatureSetting::FEATURE_STAFF_SELF_REGISTRATION), [
                'is_enabled' => '0',
                'opened_at' => null,
                'closed_at' => null,
            ]);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('feature_settings', [
            'feature_key' => FeatureSetting::FEATURE_STAFF_SELF_REGISTRATION,
            'is_enabled' => false,
        ]);
    }

    public function test_toggle_on_is_rejected_without_future_closed_at(): void
    {
        FeatureSetting::updateOrCreate(
            ['feature_key' => FeatureSetting::FEATURE_STAFF_SELF_REGISTRATION],
            [
                'name' => 'スタッフセルフ登録',
                'is_enabled' => false,
                'opened_at' => null,
                'closed_at' => null,
            ]
        );

        $response = $this->actingAs($this->admin)
            ->patch(route('feature-settings.toggle', FeatureSetting::FEATURE_STAFF_SELF_REGISTRATION));

        $response->assertRedirect();
        $response->assertSessionHas('error');

        $setting = FeatureSetting::where('feature_key', FeatureSetting::FEATURE_STAFF_SELF_REGISTRATION)->firstOrFail();
        $this->assertFalse($setting->is_enabled);
    }

    public function test_close_expired_command_disables_only_expired_enabled_features(): void
    {
        $expired = FeatureSetting::create([
            'feature_key' => 'expired_feature',
            'name' => '期限切れ機能',
            'is_enabled' => true,
            'opened_at' => now()->subDays(10),
            'closed_at' => now()->subMinute(),
        ]);

        $activeFuture = FeatureSetting::create([
            'feature_key' => 'active_future_feature',
            'name' => '有効期間中機能',
            'is_enabled' => true,
            'opened_at' => now()->subDay(),
            'closed_at' => now()->addDays(5),
        ]);

        $this->artisan('feature:close-expired')
            ->assertExitCode(0)
            ->expectsOutputToContain('停止件数: 1');

        $this->assertFalse($expired->fresh()->is_enabled);
        $this->assertTrue($activeFuture->fresh()->is_enabled);
    }
}
