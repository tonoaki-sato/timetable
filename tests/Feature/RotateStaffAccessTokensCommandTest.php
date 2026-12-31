<?php

namespace Tests\Feature;

use App\Enums\PdfReportKey;
use App\Models\EditionPdfSnapshot;
use App\Models\FestivalEdition;
use App\Models\Staff;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class RotateStaffAccessTokensCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_dry_run_does_not_modify_tokens(): void
    {
        $staffA = Staff::factory()->create(['access_token' => 'dry_run_token_alpha_123456789012']);
        $staffB = Staff::factory()->create(['access_token' => 'dry_run_token_beta__123456789012']);

        $this->artisan('staff:rotate-tokens', ['--dry-run' => true])
            ->assertExitCode(0)
            ->expectsOutputToContain('ローテーション対象: 2 件');

        $this->assertSame('dry_run_token_alpha_123456789012', $staffA->fresh()->access_token);
        $this->assertSame('dry_run_token_beta__123456789012', $staffB->fresh()->access_token);
    }

    public function test_rotate_tokens_invalidates_old_url_activates_new_url_and_hides_tokens_from_output(): void
    {
        $oldToken = 'old_token_to_rotate_123456789012';
        $staff = Staff::factory()->create([
            'access_token' => $oldToken,
            'reissue_count' => 0,
            'is_active' => true,
        ]);

        $exitCode = Artisan::call('staff:rotate-tokens', ['--force' => true]);
        $output = Artisan::output();

        $this->assertSame(0, $exitCode);
        $staff->refresh();

        $this->assertNotSame($oldToken, $staff->access_token);
        $this->assertSame(32, strlen($staff->access_token));
        $this->assertSame(1, $staff->reissue_count);
        $this->assertNotNull($staff->token_reissued_at);

        // 新旧トークン本体がコマンド出力へ漏れていないこと
        $this->assertStringNotContainsString($oldToken, $output);
        $this->assertStringNotContainsString($staff->access_token, $output);

        // 旧 URL は 404、新 URL は 200
        $this->get(route('staff.myshift', ['token' => $oldToken]))->assertStatus(404);
        $this->get(route('staff.myshift', ['token' => $staff->access_token]))->assertStatus(200);
    }

    public function test_silent_reissue_and_filters_work_correctly(): void
    {
        $activeTarget = Staff::factory()->create([
            'access_token' => 'active_target_token_123456789012',
            'is_active' => true,
            'reissue_count' => 0,
        ]);
        $inactiveStaff = Staff::factory()->create([
            'access_token' => 'inactive_staff_tok__123456789012',
            'is_active' => false,
            'reissue_count' => 0,
        ]);

        $this->artisan('staff:rotate-tokens', [
            '--only-active' => true,
            '--silent-reissue' => true,
            '--force' => true,
        ])->assertExitCode(0);

        $activeTarget->refresh();
        $inactiveStaff->refresh();

        $this->assertNotSame('active_target_token_123456789012', $activeTarget->access_token);
        $this->assertSame(0, $activeTarget->reissue_count);
        $this->assertNotNull($activeTarget->token_reissued_at);
        $this->assertSame('inactive_staff_tok__123456789012', $inactiveStaff->access_token);

        // --staff-id 指定テスト
        $otherActive = Staff::factory()->create([
            'access_token' => 'other_active_token__123456789012',
            'is_active' => true,
        ]);
        $this->artisan('staff:rotate-tokens', [
            '--staff-id' => [$otherActive->id],
            '--silent-reissue' => true,
            '--force' => true,
        ])->assertExitCode(0);

        $this->assertNotSame('other_active_token__123456789012', $otherActive->fresh()->access_token);
        $this->assertSame($activeTarget->access_token, $activeTarget->fresh()->access_token);
    }

    public function test_warns_when_staff_cards_snapshots_exist(): void
    {
        $user = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $edition = FestivalEdition::factory()->create();
        Staff::factory()->create();

        EditionPdfSnapshot::create([
            'festival_edition_id' => $edition->id,
            'report_key' => PdfReportKey::StaffCards->value,
            'category' => PdfReportKey::StaffCards->category()->value,
            'report_title' => PdfReportKey::StaffCards->label(),
            'version_label' => 'テスト版',
            'original_filename' => 'staff_cards_test.pdf',
            'storage_disk' => 'local',
            'storage_path' => 'snapshots/staff_cards_test.pdf',
            'file_size_bytes' => 1024,
            'sha256_hash' => hash('sha256', 'dummy'),
            'contains_sensitive' => true,
            'is_locked' => false,
            'created_by' => $user->id,
        ]);

        $this->artisan('staff:rotate-tokens', ['--force' => true])
            ->assertExitCode(0)
            ->expectsOutputToContain('staff_cards（QR付き名札）が 1 件存在します');
    }
}
