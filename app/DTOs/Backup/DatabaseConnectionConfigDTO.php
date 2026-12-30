<?php

namespace App\DTOs\Backup;

use RuntimeException;
use SensitiveParameter;

/**
 * DBバックアップ実行用の接続設定DTO（パスワードをマスクして保持）
 */
readonly class DatabaseConnectionConfigDTO
{
    public function __construct(
        public string $connectionName,
        public string $driver,
        public string $host,
        public int $port,
        public string $database,
        public string $username,
        #[SensitiveParameter] public string $password,
        public string $unixSocket,
        public string $charset,
    ) {}

    /**
     * config('database.connections.*') の配列から DTO を生成する
     *
     * @param  array<string, mixed>  $config
     */
    public static function fromConfig(string $connectionName, array $config): self
    {
        $driver = (string) ($config['driver'] ?? '');
        if (! in_array($driver, ['mysql', 'mariadb'], true)) {
            throw new RuntimeException(
                "DBバックアップは mysql / mariadb 接続のみ対応しています（指定された接続: {$connectionName}, ドライバ: {$driver}）。"
            );
        }

        $database = trim((string) ($config['database'] ?? ''));
        if ($database === '') {
            throw new RuntimeException("DB接続 '{$connectionName}' のデータベース名が設定されていません。");
        }

        $host = trim((string) ($config['host'] ?? '127.0.0.1'));
        $port = (int) ($config['port'] ?? 3306);
        if ($port <= 0) {
            $port = 3306;
        }

        $charset = trim((string) ($config['charset'] ?? 'utf8mb4'));
        if ($charset === '') {
            $charset = 'utf8mb4';
        }

        return new self(
            connectionName: $connectionName,
            driver: $driver,
            host: $host,
            port: $port,
            database: $database,
            username: (string) ($config['username'] ?? ''),
            password: (string) ($config['password'] ?? ''),
            unixSocket: trim((string) ($config['unix_socket'] ?? '')),
            charset: $charset,
        );
    }

    /**
     * ファイル名として安全なデータベース名プレフィックスを返す
     */
    public function sanitizedDatabaseName(): string
    {
        $sanitized = preg_replace('/[^A-Za-z0-9_-]+/', '_', $this->database) ?? '';
        $sanitized = trim($sanitized, '_-');

        return $sanitized !== '' ? $sanitized : 'database';
    }

    /**
     * @return array<string, mixed>
     */
    public function __debugInfo(): array
    {
        return [
            'connectionName' => $this->connectionName,
            'driver' => $this->driver,
            'host' => $this->host,
            'port' => $this->port,
            'database' => $this->database,
            'username' => $this->username,
            'password' => '********',
            'unixSocket' => $this->unixSocket,
            'charset' => $this->charset,
        ];
    }
}
