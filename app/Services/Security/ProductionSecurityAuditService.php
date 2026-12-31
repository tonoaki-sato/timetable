<?php

namespace App\Services\Security;

use App\DTOs\Security\SecurityCheckItemDTO;
use App\Models\FeatureSetting;
use Illuminate\Support\Facades\Schema;
use Throwable;

class ProductionSecurityAuditService
{
    /**
     * 本番セキュリティ設定・パーミッション・運用状態を診断する
     *
     * @return list<SecurityCheckItemDTO>
     */
    public function audit(?string $basePath = null, bool $allowLocalEnvPermissions = false): array
    {
        $root = rtrim($basePath ?? base_path(), DIRECTORY_SEPARATOR);

        return [
            $this->checkAppEnv(),
            $this->checkAppDebug(),
            $this->checkAppUrlHttps(),
            $this->checkForceHttps(),
            $this->checkLogLevel(),
            $this->checkSessionEncrypt(),
            $this->checkSessionSecureCookie(),
            $this->checkSessionHttpOnly(),
            $this->checkSessionSameSite(),
            $this->checkDompdfJavascript(),
            $this->checkSeedAdminCredentials(),
            $this->checkEnvPermissions($root, $allowLocalEnvPermissions),
            $this->checkStoragePermissions($root),
            $this->checkPublicPermissions($root),
            $this->checkSelfRegistrationStatus(),
        ];
    }

    private function checkAppEnv(): SecurityCheckItemDTO
    {
        $actual = (string) config('app.env');

        return new SecurityCheckItemDTO(
            code: 'app_env',
            label: 'APP_ENV が production であること',
            status: $actual === 'production' ? 'pass' : 'fail',
            actual: $actual !== '' ? $actual : '(empty)',
            expected: 'production',
            remediation: '.env で APP_ENV=production を設定し php artisan optimize を再実行してください。',
        );
    }

    private function checkAppDebug(): SecurityCheckItemDTO
    {
        $debug = (bool) config('app.debug');

        return new SecurityCheckItemDTO(
            code: 'app_debug',
            label: 'APP_DEBUG が無効であること',
            status: $debug ? 'fail' : 'pass',
            actual: $debug ? 'true' : 'false',
            expected: 'false',
            remediation: '.env で APP_DEBUG=false を設定し php artisan config:cache を再実行してください。',
        );
    }

    private function checkAppUrlHttps(): SecurityCheckItemDTO
    {
        $url = (string) config('app.url');
        $isHttps = str_starts_with(strtolower($url), 'https://');

        return new SecurityCheckItemDTO(
            code: 'app_url_https',
            label: 'APP_URL が https:// で開始していること',
            status: $isHttps ? 'pass' : 'fail',
            actual: $url !== '' ? $url : '(empty)',
            expected: 'https://...',
            remediation: '.env で APP_URL を本番の https:// URL に設定してください。',
        );
    }

    private function checkForceHttps(): SecurityCheckItemDTO
    {
        $forceHttps = (bool) config('security.force_https');

        return new SecurityCheckItemDTO(
            code: 'force_https',
            label: 'HTTPS 強制（APP_FORCE_HTTPS）が有効であること',
            status: $forceHttps ? 'pass' : 'fail',
            actual: $forceHttps ? 'true' : 'false',
            expected: 'true',
            remediation: '.env で APP_FORCE_HTTPS=true（さくら SNI SSL 利用時は APP_TRUST_SAKURA_SSL_PROXY=true も）を設定してください。',
        );
    }

    private function checkLogLevel(): SecurityCheckItemDTO
    {
        $level = strtolower((string) config('logging.channels.single.level', 'debug'));

        return new SecurityCheckItemDTO(
            code: 'log_level',
            label: 'LOG_LEVEL が debug 以外であること',
            status: $level === 'debug' ? 'warn' : 'pass',
            actual: $level,
            expected: 'warning (or info/error)',
            remediation: '.env で LOG_LEVEL=warning を設定して詳細ログの肥大化・情報混入を抑制してください。',
        );
    }

    private function checkSessionEncrypt(): SecurityCheckItemDTO
    {
        $encrypt = (bool) config('session.encrypt');

        return new SecurityCheckItemDTO(
            code: 'session_encrypt',
            label: 'SESSION_ENCRYPT が有効であること',
            status: $encrypt ? 'pass' : 'fail',
            actual: $encrypt ? 'true' : 'false',
            expected: 'true',
            remediation: '.env で SESSION_ENCRYPT=true を設定してください。',
        );
    }

    private function checkSessionSecureCookie(): SecurityCheckItemDTO
    {
        $secure = config('session.secure');

        return new SecurityCheckItemDTO(
            code: 'session_secure_cookie',
            label: 'SESSION_SECURE_COOKIE が true であること',
            status: $secure === true ? 'pass' : 'fail',
            actual: $secure === null ? 'null' : ($secure ? 'true' : 'false'),
            expected: 'true',
            remediation: '.env で SESSION_SECURE_COOKIE=true を設定してください。',
        );
    }

    private function checkSessionHttpOnly(): SecurityCheckItemDTO
    {
        $httpOnly = (bool) config('session.http_only');

        return new SecurityCheckItemDTO(
            code: 'session_http_only',
            label: 'SESSION_HTTP_ONLY が有効であること',
            status: $httpOnly ? 'pass' : 'fail',
            actual: $httpOnly ? 'true' : 'false',
            expected: 'true',
            remediation: '.env で SESSION_HTTP_ONLY=true を設定してください。',
        );
    }

    private function checkSessionSameSite(): SecurityCheckItemDTO
    {
        $sameSite = strtolower((string) config('session.same_site', ''));
        $valid = in_array($sameSite, ['lax', 'strict'], true);

        return new SecurityCheckItemDTO(
            code: 'session_same_site',
            label: 'SESSION_SAME_SITE が lax または strict であること',
            status: $valid ? 'pass' : 'fail',
            actual: $sameSite !== '' ? $sameSite : '(empty)',
            expected: 'lax or strict',
            remediation: '.env で SESSION_SAME_SITE=lax（または strict）を設定してください。',
        );
    }

    private function checkDompdfJavascript(): SecurityCheckItemDTO
    {
        $enabled = (bool) config('dompdf.options.enable_javascript', true);

        return new SecurityCheckItemDTO(
            code: 'dompdf_js',
            label: 'DomPDF enable_javascript が無効であること',
            status: $enabled ? 'fail' : 'pass',
            actual: $enabled ? 'true' : 'false',
            expected: 'false',
            remediation: 'config/dompdf.php の options.enable_javascript を false に設定してください。',
        );
    }

    private function checkSeedAdminCredentials(): SecurityCheckItemDTO
    {
        $email = strtolower(trim((string) config('festival.seed_admin.email', '')));
        $password = (string) config('festival.seed_admin.password', '');
        $issues = [];

        if ($email === '' || $email === 'admin@example.com') {
            $issues[] = 'email=default';
        }

        if ($password === '' || strtolower($password) === 'password' || strlen($password) < 12) {
            $issues[] = 'password=weak_or_short';
        }

        if ($issues === []) {
            return new SecurityCheckItemDTO(
                code: 'seed_admin_credentials',
                label: 'シード管理者認証情報が既定値・弱パスワードでないこと',
                status: 'pass',
                actual: 'configured (non-default)',
                expected: 'non-default email & password >= 12 chars',
                remediation: '問題ありません。',
            );
        }

        $isProduction = config('app.env') === 'production';

        return new SecurityCheckItemDTO(
            code: 'seed_admin_credentials',
            label: 'シード管理者認証情報が既定値・弱パスワードでないこと',
            status: $isProduction ? 'fail' : 'warn',
            actual: implode(', ', $issues),
            expected: 'non-default email & password >= 12 chars',
            remediation: '.env で SEED_ADMIN_EMAIL / SEED_ADMIN_PASSWORD（12文字以上）を設定してください。',
        );
    }

    private function checkEnvPermissions(string $root, bool $allowLocalEnvPermissions): SecurityCheckItemDTO
    {
        $envPath = $root.DIRECTORY_SEPARATOR.'.env';

        if (! is_file($envPath)) {
            return new SecurityCheckItemDTO(
                code: 'env_permissions',
                label: '.env ファイルのパーミッションが 0600 であること',
                status: 'warn',
                actual: 'file not found',
                expected: '0600',
                remediation: '本番環境に .env を配置し chmod 600 .env を実行してください。',
            );
        }

        clearstatcache(true, $envPath);
        $perms = fileperms($envPath);
        $mode = $perms !== false ? ($perms & 0777) : -1;
        $octal = $mode >= 0 ? sprintf('%04o', $mode) : 'unknown';

        if ($mode === 0600) {
            $status = 'pass';
        } elseif ($allowLocalEnvPermissions && $mode === 0644) {
            $status = 'warn';
        } else {
            $status = ($mode >= 0 && ($mode & 0077) === 0) ? 'pass' : 'fail';
        }

        return new SecurityCheckItemDTO(
            code: 'env_permissions',
            label: '.env ファイルのパーミッションが 0600 であること',
            status: $status,
            actual: $octal,
            expected: '0600',
            remediation: '本番さくら環境で chmod 600 .env（または scripts/sakura-harden-permissions.sh --confirm-production）を実行してください。',
        );
    }

    private function checkStoragePermissions(string $root): SecurityCheckItemDTO
    {
        $targets = [
            $root.DIRECTORY_SEPARATOR.'storage',
            $root.DIRECTORY_SEPARATOR.'bootstrap'.DIRECTORY_SEPARATOR.'cache',
        ];
        $violations = [];

        foreach ($targets as $target) {
            if (! is_dir($target)) {
                continue;
            }

            $this->scanDirectoryPermissions(
                directory: $target,
                root: $root,
                forbiddenMask: 0027,
                violations: $violations,
            );
        }

        if ($violations === []) {
            return new SecurityCheckItemDTO(
                code: 'storage_permissions',
                label: 'storage/・bootstrap/cache/ に過剰権限（g+w / o+rwx）がないこと',
                status: 'pass',
                actual: 'no violations',
                expected: 'dirs 0700 / files 0600 (no g+w, o+rwx)',
                remediation: '問題ありません。',
            );
        }

        $sample = implode(', ', array_slice($violations, 0, 3));
        $count = count($violations);

        return new SecurityCheckItemDTO(
            code: 'storage_permissions',
            label: 'storage/・bootstrap/cache/ に過剰権限（g+w / o+rwx）がないこと',
            status: 'fail',
            actual: "{$count} violation(s): {$sample}",
            expected: 'dirs 0700 / files 0600 (no g+w, o+rwx)',
            remediation: '本番さくら環境で sh scripts/sakura-harden-permissions.sh --confirm-production を実行してください。',
        );
    }

    private function checkPublicPermissions(string $root): SecurityCheckItemDTO
    {
        $publicDir = $root.DIRECTORY_SEPARATOR.'public';

        if (! is_dir($publicDir)) {
            return new SecurityCheckItemDTO(
                code: 'public_permissions',
                label: 'public/ にワールド書込権限（o+w）がないこと',
                status: 'warn',
                actual: 'directory not found',
                expected: 'dirs 0755 / files 0644 (no o+w)',
                remediation: 'public/ ディレクトリの存在と権限を確認してください。',
            );
        }

        $violations = [];
        $this->scanDirectoryPermissions(
            directory: $publicDir,
            root: $root,
            forbiddenMask: 0002,
            violations: $violations,
        );

        if ($violations === []) {
            return new SecurityCheckItemDTO(
                code: 'public_permissions',
                label: 'public/ にワールド書込権限（o+w）がないこと',
                status: 'pass',
                actual: 'no violations',
                expected: 'dirs 0755 / files 0644 (no o+w)',
                remediation: '問題ありません。',
            );
        }

        $sample = implode(', ', array_slice($violations, 0, 3));
        $count = count($violations);

        return new SecurityCheckItemDTO(
            code: 'public_permissions',
            label: 'public/ にワールド書込権限（o+w）がないこと',
            status: 'fail',
            actual: "{$count} violation(s): {$sample}",
            expected: 'dirs 0755 / files 0644 (no o+w)',
            remediation: '本番さくら環境で sh scripts/sakura-harden-permissions.sh --confirm-production を実行してください。',
        );
    }

    private function checkSelfRegistrationStatus(): SecurityCheckItemDTO
    {
        try {
            if (! Schema::hasTable('feature_settings')) {
                return new SecurityCheckItemDTO(
                    code: 'self_registration_status',
                    label: 'Webセルフ登録（/join）が無期限オープンでないこと',
                    status: 'warn',
                    actual: 'feature_settings table missing',
                    expected: 'disabled or bounded by closed_at',
                    remediation: 'マイグレーション後に /staff の受付設定を確認してください。',
                );
            }

            $setting = FeatureSetting::where('feature_key', FeatureSetting::FEATURE_STAFF_SELF_REGISTRATION)->first();
        } catch (Throwable $e) {
            return new SecurityCheckItemDTO(
                code: 'self_registration_status',
                label: 'Webセルフ登録（/join）が無期限オープンでないこと',
                status: 'warn',
                actual: 'db unavailable',
                expected: 'disabled or bounded by closed_at',
                remediation: 'DB 接続確認後に再実行してください。',
            );
        }

        if ($setting === null || ! $setting->is_enabled) {
            return new SecurityCheckItemDTO(
                code: 'self_registration_status',
                label: 'Webセルフ登録（/join）が無期限オープンでないこと',
                status: 'pass',
                actual: 'disabled',
                expected: 'disabled or bounded by closed_at',
                remediation: '問題ありません。',
            );
        }

        if ($setting->closed_at === null) {
            return new SecurityCheckItemDTO(
                code: 'self_registration_status',
                label: 'Webセルフ登録（/join）が無期限オープンでないこと',
                status: 'fail',
                actual: 'enabled without closed_at',
                expected: 'disabled or bounded by closed_at',
                remediation: 'スタッフ一覧（/staff）の受付設定から終了日時を設定するか即時停止してください。',
            );
        }

        if ($setting->isOpen()) {
            return new SecurityCheckItemDTO(
                code: 'self_registration_status',
                label: 'Webセルフ登録（/join）が無期限オープンでないこと',
                status: 'warn',
                actual: 'open until '.$setting->closed_at->timezone('Asia/Tokyo')->format('Y-m-d H:i'),
                expected: 'disabled outside recruitment window',
                remediation: '募集期間外の場合は停止してください。',
            );
        }

        return new SecurityCheckItemDTO(
            code: 'self_registration_status',
            label: 'Webセルフ登録（/join）が無期限オープンでないこと',
            status: 'pass',
            actual: 'closed or upcoming (bounded)',
            expected: 'disabled or bounded by closed_at',
            remediation: '問題ありません。',
        );
    }

    /**
     * @param  list<string>  $violations
     */
    private function scanDirectoryPermissions(
        string $directory,
        string $root,
        int $forbiddenMask,
        array &$violations,
    ): void {
        clearstatcache(true, $directory);
        $rootPerms = @fileperms($directory);
        if ($rootPerms !== false && (($rootPerms & 0777) & $forbiddenMask) !== 0) {
            $violations[] = $this->formatViolation($directory, $root, $rootPerms & 0777);
        }

        if (! is_readable($directory)) {
            $relative = ltrim(str_replace($root, '', $directory), DIRECTORY_SEPARATOR);
            $violations[] = sprintf('%s (unreadable)', $relative !== '' ? $relative : '.');

            return;
        }

        $entries = @scandir($directory);
        if ($entries === false) {
            $relative = ltrim(str_replace($root, '', $directory), DIRECTORY_SEPARATOR);
            $violations[] = sprintf('%s (unreadable)', $relative !== '' ? $relative : '.');

            return;
        }

        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }

            $path = $directory.DIRECTORY_SEPARATOR.$entry;
            if (is_link($path)) {
                continue;
            }

            $perms = @fileperms($path);
            if ($perms !== false) {
                $mode = $perms & 0777;
                if (($mode & $forbiddenMask) !== 0) {
                    $violations[] = $this->formatViolation($path, $root, $mode);
                }
            }

            if (is_dir($path)) {
                $this->scanDirectoryPermissions($path, $root, $forbiddenMask, $violations);
            }
        }
    }

    private function formatViolation(string $path, string $root, int $mode): string
    {
        $relative = ltrim(str_replace($root, '', $path), DIRECTORY_SEPARATOR);

        return sprintf('%s (%04o)', $relative !== '' ? $relative : '.', $mode);
    }
}
