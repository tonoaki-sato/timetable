<?php

namespace Tests\Unit\Services\Backup;

use App\Services\Backup\BackupCryptoService;
use Illuminate\Support\Facades\Process;
use RuntimeException;
use Tests\TestCase;

class BackupCryptoServiceTest extends TestCase
{
    private string $tempDir;

    private BackupCryptoService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tempDir = sys_get_temp_dir().'/backup_crypto_test_'.bin2hex(random_bytes(6));
        mkdir($this->tempDir, 0700, true);
        $this->service = new BackupCryptoService;
    }

    protected function tearDown(): void
    {
        $this->removeDirectory($this->tempDir);

        parent::tearDown();
    }

    public function test_compress_gzip_creates_valid_0600_archive_and_detects_corruption(): void
    {
        $sourcePath = $this->tempDir.'/sample.sql';
        $gzipPath = $this->tempDir.'/sample.sql.gz';
        $payload = str_repeat("INSERT INTO tasks VALUES (1, '保土ケ谷宿場まつり');\n", 500);
        file_put_contents($sourcePath, $payload);

        $this->service->compressGzip($sourcePath, $gzipPath, 6, 0600);

        $this->assertFileExists($gzipPath);
        $this->assertSame(0600, fileperms($gzipPath) & 0777);

        $this->service->verifyGzipFile($gzipPath);
        $this->assertSame($payload, gzdecode((string) file_get_contents($gzipPath)));

        $corruptPath = $this->tempDir.'/corrupt.sql.gz';
        file_put_contents($corruptPath, 'not a gzip file');

        $this->expectException(RuntimeException::class);
        $this->service->verifyGzipFile($corruptPath);
    }

    public function test_encrypt_and_decrypt_round_trip_across_edge_and_multichunk_sizes(): void
    {
        $passphrase = 'S@kura-Test-Passphrase#2026!';
        $cases = [
            'empty' => '',
            'small' => 'hello world',
            'exact_block' => str_repeat('A', 16),
            'exact_chunk' => str_repeat('B', 65536),
            'multichunk' => random_bytes(150000),
        ];

        foreach ($cases as $name => $content) {
            $plainPath = $this->tempDir."/{$name}.bin";
            $encPath = $this->tempDir."/{$name}.bin.enc";
            $decPath = $this->tempDir."/{$name}.dec";

            file_put_contents($plainPath, $content);

            $this->service->encryptFile($plainPath, $encPath, $passphrase, 0600);
            $this->assertSame(0600, fileperms($encPath) & 0777);
            $this->assertSame('Salted__', substr((string) file_get_contents($encPath), 0, 8));

            $this->service->decryptFile($encPath, $decPath, $passphrase, 0600);
            $this->assertSame(0600, fileperms($decPath) & 0777);
            $this->assertSame($content, file_get_contents($decPath), "Failed round-trip for case: {$name}");
        }
    }

    public function test_encrypted_file_is_compatible_with_openssl_cli(): void
    {
        $passphrase = 'OpenSSL-Compat-Pass!2026';
        $plainPath = $this->tempDir.'/compat.sql.gz';
        $encPath = $this->tempDir.'/compat.sql.gz.enc';
        $cliDecPath = $this->tempDir.'/compat.cli.dec';
        $payload = random_bytes(140000);
        file_put_contents($plainPath, $payload);

        $this->service->encryptFile($plainPath, $encPath, $passphrase, 0600);

        $result = Process::env(['TEST_BACKUP_PASS' => $passphrase])->run([
            'openssl',
            'enc',
            '-d',
            '-aes-256-cbc',
            '-pbkdf2',
            '-iter',
            (string) BackupCryptoService::PBKDF2_ITERATIONS,
            '-md',
            'sha256',
            '-in',
            $encPath,
            '-out',
            $cliDecPath,
            '-pass',
            'env:TEST_BACKUP_PASS',
        ]);

        $this->assertTrue($result->successful(), 'openssl decrypt failed: '.$result->errorOutput());
        $this->assertSame($payload, file_get_contents($cliDecPath));
    }

    public function test_decrypt_with_wrong_passphrase_throws_and_removes_partial_output(): void
    {
        $plainPath = $this->tempDir.'/secret.bin';
        $encPath = $this->tempDir.'/secret.bin.enc';
        $decPath = $this->tempDir.'/secret.dec';
        file_put_contents($plainPath, random_bytes(70000));

        $this->service->encryptFile($plainPath, $encPath, 'correct-pass', 0600);

        try {
            $this->service->decryptFile($encPath, $decPath, 'wrong-pass', 0600);
            $this->fail('Expected RuntimeException for wrong passphrase.');
        } catch (RuntimeException) {
            $this->assertFileDoesNotExist($decPath);
        }
    }

    public function test_checksum_write_verify_and_tamper_detection(): void
    {
        $targetPath = $this->tempDir.'/dump.sql.gz';
        $checksumPath = $targetPath.'.sha256';
        file_put_contents($targetPath, 'backup-content-12345');

        $hash = $this->service->writeChecksumFile($targetPath, $checksumPath, 0600);

        $this->assertSame(64, strlen($hash));
        $this->assertSame(0600, fileperms($checksumPath) & 0777);
        $this->assertTrue($this->service->verifyChecksumFile($targetPath, $checksumPath));

        file_put_contents($targetPath, 'backup-content-12346');
        $this->assertFalse($this->service->verifyChecksumFile($targetPath, $checksumPath));
    }

    private function removeDirectory(string $directory): void
    {
        if (! is_dir($directory)) {
            return;
        }

        $items = scandir($directory) ?: [];
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $path = $directory.'/'.$item;
            if (is_dir($path)) {
                $this->removeDirectory($path);
            } else {
                @unlink($path);
            }
        }
        @rmdir($directory);
    }
}
