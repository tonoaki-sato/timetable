<?php

namespace Tests\Unit\Services\Backup;

use App\DTOs\Backup\DatabaseConnectionConfigDTO;
use App\Services\Backup\MysqlDumpService;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\Process;
use RuntimeException;
use Tests\TestCase;

class MysqlDumpServiceTest extends TestCase
{
    private string $tempDir;

    private MysqlDumpService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tempDir = sys_get_temp_dir().'/backup_mysqldump_test_'.bin2hex(random_bytes(6));
        mkdir($this->tempDir, 0700, true);
        $this->service = new MysqlDumpService;
    }

    protected function tearDown(): void
    {
        $this->removeDirectory($this->tempDir);

        parent::tearDown();
    }

    public function test_dump_uses_secure_defaults_extra_file_and_detects_optional_flags(): void
    {
        $specialPassword = 'p#"a$s\\word with space';
        $connection = DatabaseConnectionConfigDTO::fromConfig('mysql', [
            'driver' => 'mysql',
            'host' => 'mysql999.db.sakura.ne.jp',
            'port' => 3306,
            'database' => 'aramashi_timetable',
            'username' => 'aramashi',
            'password' => $specialPassword,
            'charset' => 'utf8mb4',
        ]);

        $outputSqlPath = $this->tempDir.'/dump.sql';
        $capturedOptionsFile = null;
        $capturedOptionsContent = null;
        $capturedOptionsPerms = null;

        Process::fake(function (PendingProcess $process) use (
            &$capturedOptionsFile,
            &$capturedOptionsContent,
            &$capturedOptionsPerms,
            $outputSqlPath,
        ) {
            /** @var list<string> $cmd */
            $cmd = $process->command;
            if (in_array('--help', $cmd, true)) {
                return Process::result(output: "  --column-statistics\n  --set-gtid-purged=name\n");
            }

            $optionsArg = $cmd[1] ?? '';
            if (str_starts_with($optionsArg, '--defaults-extra-file=')) {
                $capturedOptionsFile = substr($optionsArg, strlen('--defaults-extra-file='));
                if (is_file($capturedOptionsFile)) {
                    $capturedOptionsPerms = fileperms($capturedOptionsFile) & 0777;
                    $capturedOptionsContent = (string) file_get_contents($capturedOptionsFile);
                }
            }

            file_put_contents($outputSqlPath, "SELECT 1;\n-- Dump completed on 2026-12-31  3:30:00\n");

            return Process::result(output: '');
        });

        $this->service->dumpToFile($connection, $outputSqlPath, '/usr/local/bin/mysqldump', 120);

        $this->assertNotNull($capturedOptionsFile);
        $this->assertSame(0600, $capturedOptionsPerms);
        $this->assertStringContainsString('[client]', (string) $capturedOptionsContent);
        $this->assertStringContainsString('password="p#\\"a$s\\\\word with space"', (string) $capturedOptionsContent);
        $this->assertFileDoesNotExist($capturedOptionsFile);

        Process::assertRan(function (PendingProcess $process) use ($specialPassword, $outputSqlPath): bool {
            /** @var list<string> $cmd */
            $cmd = $process->command;
            if (in_array('--help', $cmd, true)) {
                return false;
            }

            $joined = implode(' ', $cmd);

            return $cmd[0] === '/usr/local/bin/mysqldump'
                && str_starts_with($cmd[1], '--defaults-extra-file=')
                && in_array('--single-transaction', $cmd, true)
                && in_array('--quick', $cmd, true)
                && in_array('--no-tablespaces', $cmd, true)
                && in_array('--hex-blob', $cmd, true)
                && in_array('--default-character-set=utf8mb4', $cmd, true)
                && in_array('--column-statistics=0', $cmd, true)
                && in_array('--set-gtid-purged=OFF', $cmd, true)
                && in_array("--result-file={$outputSqlPath}", $cmd, true)
                && end($cmd) === 'aramashi_timetable'
                && ! str_contains($joined, $specialPassword);
        });
    }

    public function test_dump_omits_unsupported_optional_flags(): void
    {
        $connection = DatabaseConnectionConfigDTO::fromConfig('mariadb', [
            'driver' => 'mariadb',
            'host' => '127.0.0.1',
            'port' => 3306,
            'database' => 'festival',
            'username' => 'root',
            'password' => 'secret',
            'charset' => 'utf8mb4',
        ]);

        $outputSqlPath = $this->tempDir.'/mariadb.sql';

        Process::fake(function (PendingProcess $process) use ($outputSqlPath) {
            /** @var list<string> $cmd */
            $cmd = $process->command;
            if (in_array('--help', $cmd, true)) {
                return Process::result(output: 'MariaDB dump help without mysql8 flags');
            }

            file_put_contents($outputSqlPath, "-- Dump completed\n");

            return Process::result();
        });

        $this->service->dumpToFile($connection, $outputSqlPath, '/usr/bin/mysqldump');

        Process::assertRan(function (PendingProcess $process): bool {
            /** @var list<string> $cmd */
            $cmd = $process->command;
            if (in_array('--help', $cmd, true)) {
                return false;
            }

            return ! in_array('--column-statistics=0', $cmd, true)
                && ! in_array('--set-gtid-purged=OFF', $cmd, true);
        });
    }

    public function test_dump_cleans_options_file_and_masks_password_on_failure(): void
    {
        $connection = DatabaseConnectionConfigDTO::fromConfig('mysql', [
            'driver' => 'mysql',
            'host' => '127.0.0.1',
            'port' => 3306,
            'database' => 'festival',
            'username' => 'aramashi',
            'password' => 'UltraSecret99!',
            'charset' => 'utf8mb4',
        ]);

        $outputSqlPath = $this->tempDir.'/fail.sql';

        Process::fake(function (PendingProcess $process) {
            /** @var list<string> $cmd */
            $cmd = $process->command;
            if (in_array('--help', $cmd, true)) {
                return Process::result(output: '');
            }

            return Process::result(
                output: '',
                errorOutput: 'Access denied using password UltraSecret99!',
                exitCode: 2,
            );
        });

        try {
            $this->service->dumpToFile($connection, $outputSqlPath, '/usr/local/bin/mysqldump');
            $this->fail('Expected RuntimeException on mysqldump failure.');
        } catch (RuntimeException $e) {
            $this->assertStringNotContainsString('UltraSecret99!', $e->getMessage());
            $this->assertStringContainsString('********', $e->getMessage());
            $this->assertFileDoesNotExist($outputSqlPath.'.my.cnf');
        }
    }

    public function test_dump_fails_when_output_is_empty_or_missing_completion_marker(): void
    {
        $connection = DatabaseConnectionConfigDTO::fromConfig('mysql', [
            'driver' => 'mysql',
            'host' => '127.0.0.1',
            'port' => 3306,
            'database' => 'festival',
            'username' => 'root',
            'password' => 'pass',
            'charset' => 'utf8mb4',
        ]);

        $outputSqlPath = $this->tempDir.'/truncated.sql';

        Process::fake(function (PendingProcess $process) use ($outputSqlPath) {
            /** @var list<string> $cmd */
            $cmd = $process->command;
            if (in_array('--help', $cmd, true)) {
                return Process::result(output: '');
            }

            file_put_contents($outputSqlPath, 'CREATE TABLE foo (id INT);');

            return Process::result();
        });

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('完了マーカー');
        $this->service->dumpToFile($connection, $outputSqlPath, '/usr/local/bin/mysqldump');
    }

    public function test_connection_dto_rejects_sqlite_and_masks_password_in_debug_info(): void
    {
        $dto = DatabaseConnectionConfigDTO::fromConfig('mysql', [
            'driver' => 'mysql',
            'host' => 'localhost',
            'port' => 3306,
            'database' => 'test_db',
            'username' => 'u',
            'password' => 'super-secret',
            'charset' => 'utf8mb4',
        ]);

        $this->assertSame('********', $dto->__debugInfo()['password']);

        $this->expectException(RuntimeException::class);
        DatabaseConnectionConfigDTO::fromConfig('sqlite', [
            'driver' => 'sqlite',
            'database' => ':memory:',
        ]);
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
