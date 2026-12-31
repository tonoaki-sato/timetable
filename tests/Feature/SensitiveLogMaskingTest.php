<?php

namespace Tests\Feature;

use App\Support\SensitiveTokenMasker;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class SensitiveLogMaskingTest extends TestCase
{
    private string $tempDir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tempDir = sys_get_temp_dir().'/log_mask_test_'.bin2hex(random_bytes(6));
        mkdir($this->tempDir, 0700, true);
    }

    protected function tearDown(): void
    {
        if (is_dir($this->tempDir)) {
            File::deleteDirectory($this->tempDir);
        }
        parent::tearDown();
    }

    public function test_sensitive_token_masker_redacts_shift_tokens_cookies_and_context(): void
    {
        $raw = 'GET /my/shift/AbCdEfGhIjKlMnOpQrStUvWxYz123456 Cookie: staff_token=secret12345; x=1?access_token=qtoken999 mail=user@example.test';
        $masked = SensitiveTokenMasker::maskString($raw, maskEmails: true);

        $this->assertStringContainsString('/my/shift/[REDACTED]', $masked);
        $this->assertStringContainsString('staff_token=[REDACTED]', $masked);
        $this->assertStringContainsString('access_token=[REDACTED]', $masked);
        $this->assertStringContainsString('[REDACTED_EMAIL]', $masked);
        $this->assertStringNotContainsString('AbCdEfGhIjKlMnOpQrStUvWxYz123456', $masked);
        $this->assertStringNotContainsString('secret12345', $masked);
        $this->assertStringNotContainsString('qtoken999', $masked);
        $this->assertStringNotContainsString('user@example.test', $masked);

        $context = SensitiveTokenMasker::maskContext([
            'access_token' => 'topsecret12345',
            'nested' => [
                'url' => 'https://festival.example.test/my/shift/ZxCvBnMaSdFgHjKlQwErTyUiOp123456',
                'password' => 'hunter2',
            ],
        ]);

        $this->assertSame('[REDACTED]', $context['access_token']);
        $this->assertSame('[REDACTED]', $context['nested']['password']);
        $this->assertSame('https://festival.example.test/my/shift/[REDACTED]', $context['nested']['url']);
    }

    public function test_single_log_channel_tap_masks_tokens_written_to_disk(): void
    {
        $logPath = $this->tempDir.'/laravel.log';
        config()->set('logging.channels.single.path', $logPath);
        config()->set('logging.channels.single.level', 'debug');
        config()->set('security.log_masking.enabled', true);

        Log::forgetChannel('single');
        Log::channel('single')->warning('Request failed for /my/shift/RawTokenValue1234567890abcdef', [
            'access_token' => 'ContextSecretToken123456',
        ]);

        $this->assertFileExists($logPath);
        $contents = (string) file_get_contents($logPath);
        $this->assertStringContainsString('/my/shift/[REDACTED]', $contents);
        $this->assertStringContainsString('"access_token":"[REDACTED]"', $contents);
        $this->assertStringNotContainsString('RawTokenValue1234567890abcdef', $contents);
        $this->assertStringNotContainsString('ContextSecretToken123456', $contents);
    }

    public function test_sanitize_log_command_masks_access_log_and_sets_0600_permissions(): void
    {
        $inputPath = $this->tempDir.'/access.log';
        $outputPath = $this->tempDir.'/sanitized.log';
        $rawLog = implode("\n", [
            '203.0.113.1 - - [31/Dec/2026:12:00:00 +0900] "GET /my/shift/TokenForShiftAccess1234567890 HTTP/1.1" 200 1234',
            '203.0.113.2 - - [31/Dec/2026:12:01:00 +0900] "GET /dashboard HTTP/1.1" 200 5678 user=alice@example.test',
        ])."\n";
        file_put_contents($inputPath, $rawLog);

        $this->artisan('security:sanitize-log', [
            'input' => $inputPath,
            '--output' => $outputPath,
            '--mask-emails' => true,
        ])
            ->assertExitCode(0)
            ->expectsOutputToContain('マスク行数: 2');

        $this->assertFileExists($outputPath);
        $sanitized = (string) file_get_contents($outputPath);
        $this->assertStringContainsString('/my/shift/[REDACTED]', $sanitized);
        $this->assertStringContainsString('[REDACTED_EMAIL]', $sanitized);
        $this->assertStringNotContainsString('TokenForShiftAccess1234567890', $sanitized);
        $this->assertStringNotContainsString('alice@example.test', $sanitized);

        clearstatcache(true, $outputPath);
        $this->assertSame(0600, fileperms($outputPath) & 0777);
    }
}
