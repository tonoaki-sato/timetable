<?php

namespace App\Support;

class SensitiveTokenMasker
{
    /**
     * マスク対象のコンテキストキー名（小文字比較）
     *
     * @var list<string>
     */
    private const array SENSITIVE_KEYS = [
        'access_token',
        'staff_token',
        'token',
        'password',
        'current_password',
        'password_confirmation',
    ];

    /**
     * 文字列中のマイシフトトークン・Cookie・クエリトークン（および任意でメール）をマスクする
     */
    public static function maskString(string $text, bool $maskEmails = false): string
    {
        $masked = (string) preg_replace(
            '#(/my/shift/)[A-Za-z0-9_-]{8,}#',
            '$1[REDACTED]',
            $text,
        );

        $masked = (string) preg_replace(
            '/\b(staff_token=)[^;\s&"\']+/i',
            '$1[REDACTED]',
            $masked,
        );

        $masked = (string) preg_replace(
            '/([?&](?:access_token|token)=)[^&\s"\']+/i',
            '$1[REDACTED]',
            $masked,
        );

        if ($maskEmails) {
            $masked = (string) preg_replace(
                '/[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}/',
                '[REDACTED_EMAIL]',
                $masked,
            );
        }

        return $masked;
    }

    /**
     * ログコンテキスト配列内の機微キー・文字列トークンを再帰的にマスクする
     *
     * @param  array<mixed>  $context
     * @return array<mixed>
     */
    public static function maskContext(array $context, bool $maskEmails = false): array
    {
        $masked = [];

        foreach ($context as $key => $value) {
            if (is_string($key) && in_array(strtolower($key), self::SENSITIVE_KEYS, true)) {
                $masked[$key] = '[REDACTED]';

                continue;
            }

            if (is_array($value)) {
                $masked[$key] = self::maskContext($value, $maskEmails);

                continue;
            }

            if (is_string($value)) {
                $masked[$key] = self::maskString($value, $maskEmails);

                continue;
            }

            $masked[$key] = $value;
        }

        return $masked;
    }
}
