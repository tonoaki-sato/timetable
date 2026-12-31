<?php

namespace App\Logging;

use App\Support\SensitiveTokenMasker;
use Illuminate\Log\Logger;
use Monolog\LogRecord;

class MaskSensitiveDataTap
{
    /**
     * Monolog プロセッサを登録し、ログ本文・コンテキスト内のトークン等を自動マスクする
     */
    public function __invoke(Logger $logger): void
    {
        $monolog = $logger->getLogger();

        if (! method_exists($monolog, 'pushProcessor')) {
            return;
        }

        $monolog->pushProcessor(static function (LogRecord $record): LogRecord {
            if (! config('security.log_masking.enabled', true)) {
                return $record;
            }

            return $record->with(
                message: SensitiveTokenMasker::maskString($record->message),
                context: SensitiveTokenMasker::maskContext($record->context),
            );
        });
    }
}
