<?php

namespace App\Services\Backup;

use RuntimeException;
use SensitiveParameter;

/**
 * バックアップファイルの gzip 圧縮・OpenSSL 互換 AES-256-CBC 暗号化・SHA-256 検証サービス
 */
class BackupCryptoService
{
    public const string CIPHER = 'aes-256-cbc';

    public const int PBKDF2_ITERATIONS = 100000;

    public const string SALT_PREFIX = 'Salted__';

    private const int CHUNK_SIZE = 65536;

    /**
     * 入力ファイルを gzip でストリーミング圧縮する
     */
    public function compressGzip(string $sourcePath, string $destinationPath, int $level = 6, int $filePermission = 0600): void
    {
        $level = max(1, min(9, $level));

        $sourceHandle = @fopen($sourcePath, 'rb');
        if ($sourceHandle === false) {
            throw new RuntimeException("圧縮元ファイルを開けませんでした: {$sourcePath}");
        }

        $gzipHandle = @gzopen($destinationPath, 'wb'.$level);
        if ($gzipHandle === false) {
            fclose($sourceHandle);
            throw new RuntimeException("gzip 出力ファイルを作成できませんでした: {$destinationPath}");
        }

        try {
            while (! feof($sourceHandle)) {
                $chunk = fread($sourceHandle, self::CHUNK_SIZE);
                if ($chunk === false) {
                    throw new RuntimeException("圧縮元ファイルの読み込みに失敗しました: {$sourcePath}");
                }

                if ($chunk === '') {
                    continue;
                }

                $written = gzwrite($gzipHandle, $chunk);
                if ($written === false || $written !== strlen($chunk)) {
                    throw new RuntimeException("gzip 書き込みに失敗しました: {$destinationPath}");
                }
            }
        } catch (\Throwable $e) {
            gzclose($gzipHandle);
            fclose($sourceHandle);
            @unlink($destinationPath);

            throw $e;
        }

        gzclose($gzipHandle);
        fclose($sourceHandle);

        if (! @chmod($destinationPath, $filePermission)) {
            @unlink($destinationPath);
            throw new RuntimeException("圧縮ファイルの権限設定に失敗しました: {$destinationPath}");
        }
    }

    /**
     * gzip ファイルのマジックバイトと終端までの展開整合性を検証する
     */
    public function verifyGzipFile(string $gzipPath): void
    {
        if (! is_file($gzipPath)) {
            throw new RuntimeException("検証対象の gzip ファイルが存在しません: {$gzipPath}");
        }

        $rawHandle = @fopen($gzipPath, 'rb');
        if ($rawHandle === false) {
            throw new RuntimeException("gzip ファイルを開けませんでした: {$gzipPath}");
        }

        $magic = fread($rawHandle, 2);
        fclose($rawHandle);

        if ($magic !== "\x1f\x8b") {
            throw new RuntimeException("gzip マジックバイトが不正です: {$gzipPath}");
        }

        $gzipHandle = @gzopen($gzipPath, 'rb');
        if ($gzipHandle === false) {
            throw new RuntimeException("gzip ストリームを開けませんでした: {$gzipPath}");
        }

        try {
            while (! gzeof($gzipHandle)) {
                $chunk = gzread($gzipHandle, self::CHUNK_SIZE);
                if ($chunk === false) {
                    throw new RuntimeException("gzip ファイルが破損しています: {$gzipPath}");
                }
            }
        } finally {
            gzclose($gzipHandle);
        }
    }

    /**
     * OpenSSL CLI 完全互換（Salted__ + PBKDF2-HMAC-SHA256 100,000回 + AES-256-CBC）で暗号化する
     */
    public function encryptFile(
        string $sourcePath,
        string $destinationPath,
        #[SensitiveParameter] string $passphrase,
        int $filePermission = 0600,
    ): void {
        if ($passphrase === '') {
            throw new RuntimeException('暗号化パスフレーズが空です。');
        }

        clearstatcache(true, $sourcePath);
        $fileSize = @filesize($sourcePath);
        if ($fileSize === false) {
            throw new RuntimeException("暗号化元ファイルのサイズを取得できませんでした: {$sourcePath}");
        }

        $sourceHandle = @fopen($sourcePath, 'rb');
        if ($sourceHandle === false) {
            throw new RuntimeException("暗号化元ファイルを開けませんでした: {$sourcePath}");
        }

        $destHandle = @fopen($destinationPath, 'wb');
        if ($destHandle === false) {
            fclose($sourceHandle);
            throw new RuntimeException("暗号化出力ファイルを作成できませんでした: {$destinationPath}");
        }

        try {
            $salt = random_bytes(8);
            [$key, $iv] = $this->deriveKeyAndIv($passphrase, $salt);

            $headerWritten = fwrite($destHandle, self::SALT_PREFIX.$salt);
            if ($headerWritten !== 16) {
                throw new RuntimeException('暗号化ヘッダの書き込みに失敗しました。');
            }

            if ($fileSize === 0) {
                $finalCipher = openssl_encrypt('', self::CIPHER, $key, OPENSSL_RAW_DATA, $iv);
                if ($finalCipher === false || fwrite($destHandle, $finalCipher) !== strlen($finalCipher)) {
                    throw new RuntimeException('空ファイルの暗号化に失敗しました。');
                }
            } else {
                $remaining = $fileSize;

                while ($remaining > self::CHUNK_SIZE) {
                    $chunk = $this->readExactBytes($sourceHandle, self::CHUNK_SIZE);
                    $cipherChunk = openssl_encrypt($chunk, self::CIPHER, $key, OPENSSL_RAW_DATA | OPENSSL_ZERO_PADDING, $iv);
                    if ($cipherChunk === false) {
                        throw new RuntimeException('AES-256-CBC チャンク暗号化に失敗しました。');
                    }

                    if (fwrite($destHandle, $cipherChunk) !== strlen($cipherChunk)) {
                        throw new RuntimeException('暗号化データの書き込みに失敗しました。');
                    }

                    $iv = substr($cipherChunk, -16);
                    $remaining -= self::CHUNK_SIZE;
                }

                $finalPlain = $this->readExactBytes($sourceHandle, $remaining);
                $finalCipher = openssl_encrypt($finalPlain, self::CIPHER, $key, OPENSSL_RAW_DATA, $iv);
                if ($finalCipher === false || fwrite($destHandle, $finalCipher) !== strlen($finalCipher)) {
                    throw new RuntimeException('AES-256-CBC 最終ブロック暗号化に失敗しました。');
                }
            }
        } catch (\Throwable $e) {
            fclose($destHandle);
            fclose($sourceHandle);
            @unlink($destinationPath);

            throw $e;
        }

        fclose($destHandle);
        fclose($sourceHandle);

        if (! @chmod($destinationPath, $filePermission)) {
            @unlink($destinationPath);
            throw new RuntimeException("暗号化ファイルの権限設定に失敗しました: {$destinationPath}");
        }
    }

    /**
     * OpenSSL CLI 互換の暗号化バックアップファイルを復号する
     */
    public function decryptFile(
        string $sourcePath,
        string $destinationPath,
        #[SensitiveParameter] string $passphrase,
        int $filePermission = 0600,
    ): void {
        if ($passphrase === '') {
            throw new RuntimeException('復号パスフレーズが空です。');
        }

        clearstatcache(true, $sourcePath);
        $fileSize = @filesize($sourcePath);
        if ($fileSize === false || $fileSize < 32) {
            throw new RuntimeException("暗号化ファイルが不正または破損しています: {$sourcePath}");
        }

        $sourceHandle = @fopen($sourcePath, 'rb');
        if ($sourceHandle === false) {
            throw new RuntimeException("暗号化ファイルを開けませんでした: {$sourcePath}");
        }

        $header = $this->readExactBytes($sourceHandle, 16);
        if (substr($header, 0, 8) !== self::SALT_PREFIX) {
            fclose($sourceHandle);
            throw new RuntimeException('暗号化ヘッダ（Salted__）が一致しません。');
        }

        $cipherSize = $fileSize - 16;
        if ($cipherSize % 16 !== 0) {
            fclose($sourceHandle);
            throw new RuntimeException('暗号文サイズが AES ブロック長の倍数ではありません。');
        }

        $destHandle = @fopen($destinationPath, 'wb');
        if ($destHandle === false) {
            fclose($sourceHandle);
            throw new RuntimeException("復号出力ファイルを作成できませんでした: {$destinationPath}");
        }

        try {
            $salt = substr($header, 8, 8);
            [$key, $iv] = $this->deriveKeyAndIv($passphrase, $salt);

            $remaining = $cipherSize;

            while ($remaining > self::CHUNK_SIZE) {
                $cipherChunk = $this->readExactBytes($sourceHandle, self::CHUNK_SIZE);
                $nextIv = substr($cipherChunk, -16);
                $plainChunk = openssl_decrypt($cipherChunk, self::CIPHER, $key, OPENSSL_RAW_DATA | OPENSSL_ZERO_PADDING, $iv);
                if ($plainChunk === false) {
                    throw new RuntimeException('AES-256-CBC チャンク復号に失敗しました。');
                }

                if (fwrite($destHandle, $plainChunk) !== strlen($plainChunk)) {
                    throw new RuntimeException('復号データの書き込みに失敗しました。');
                }

                $iv = $nextIv;
                $remaining -= self::CHUNK_SIZE;
            }

            $finalCipher = $this->readExactBytes($sourceHandle, $remaining);
            $finalPlain = openssl_decrypt($finalCipher, self::CIPHER, $key, OPENSSL_RAW_DATA, $iv);
            if ($finalPlain === false) {
                throw new RuntimeException('復号に失敗しました。パスフレーズが誤っているか、ファイルが破損しています。');
            }

            if ($finalPlain !== '' && fwrite($destHandle, $finalPlain) !== strlen($finalPlain)) {
                throw new RuntimeException('復号最終ブロックの書き込みに失敗しました。');
            }
        } catch (\Throwable $e) {
            fclose($destHandle);
            fclose($sourceHandle);
            @unlink($destinationPath);

            throw $e;
        }

        fclose($destHandle);
        fclose($sourceHandle);

        if (! @chmod($destinationPath, $filePermission)) {
            @unlink($destinationPath);
            throw new RuntimeException("復号ファイルの権限設定に失敗しました: {$destinationPath}");
        }
    }

    /**
     * ファイルの SHA-256 チェックサム（小文字16進）を計算する
     */
    public function computeSha256(string $filePath): string
    {
        $hash = @hash_file('sha256', $filePath);
        if ($hash === false) {
            throw new RuntimeException("SHA-256 チェックサムの計算に失敗しました: {$filePath}");
        }

        return $hash;
    }

    /**
     * sha256sum 互換形式のチェックサムファイル（<hash>  <basename>\n）を書き出す
     */
    public function writeChecksumFile(string $filePath, string $checksumPath, int $filePermission = 0600): string
    {
        $hash = $this->computeSha256($filePath);
        $content = $hash.'  '.basename($filePath)."\n";

        if (@file_put_contents($checksumPath, $content, LOCK_EX) === false) {
            throw new RuntimeException("チェックサムファイルの書き込みに失敗しました: {$checksumPath}");
        }

        if (! @chmod($checksumPath, $filePermission)) {
            @unlink($checksumPath);
            throw new RuntimeException("チェックサムファイルの権限設定に失敗しました: {$checksumPath}");
        }

        return $hash;
    }

    /**
     * チェックサムファイルと対象ファイルのハッシュを定数時間比較で検証する
     */
    public function verifyChecksumFile(string $filePath, string $checksumPath): bool
    {
        if (! is_file($filePath) || ! is_file($checksumPath)) {
            return false;
        }

        $content = @file_get_contents($checksumPath);
        if ($content === false) {
            return false;
        }

        $firstLine = trim(strtok($content, "\r\n") ?: '');
        if (preg_match('/^([0-9a-fA-F]{64})\b/', $firstLine, $matches) !== 1) {
            return false;
        }

        $expectedHash = strtolower($matches[1]);
        $actualHash = strtolower($this->computeSha256($filePath));

        return hash_equals($expectedHash, $actualHash);
    }

    /**
     * PBKDF2-HMAC-SHA256 で 32B 鍵と 16B IV を導出する（openssl -pbkdf2 -iter 100000 -md sha256 互換）
     *
     * @return array{0: string, 1: string}
     */
    private function deriveKeyAndIv(#[SensitiveParameter] string $passphrase, string $salt): array
    {
        $derived = hash_pbkdf2('sha256', $passphrase, $salt, self::PBKDF2_ITERATIONS, 48, true);

        return [substr($derived, 0, 32), substr($derived, 32, 16)];
    }

    /**
     * ストリームから指定バイト数を正確に読み切る
     *
     * @param  resource  $handle
     */
    private function readExactBytes($handle, int $length): string
    {
        $buffer = '';
        $remaining = $length;

        while ($remaining > 0) {
            $chunk = fread($handle, $remaining);
            if ($chunk === false || $chunk === '') {
                throw new RuntimeException('ファイルから期待されるバイト数を読み取れませんでした。');
            }

            $buffer .= $chunk;
            $remaining -= strlen($chunk);
        }

        return $buffer;
    }
}
