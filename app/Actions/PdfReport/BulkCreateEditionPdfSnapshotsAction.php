<?php

namespace App\Actions\PdfReport;

use App\Enums\PdfReportKey;
use App\Models\EditionPdfSnapshot;
use App\Models\FestivalEdition;
use App\Models\User;
use Illuminate\Support\Str;
use Throwable;

class BulkCreateEditionPdfSnapshotsAction
{
    public function __construct(
        protected CreateEditionPdfSnapshotAction $createSnapshotAction,
    ) {}

    /**
     * 複数帳票を同一バッチキーで一括確定保存する
     *
     * @param  array<int, array{report_key: string, target_id?: int|null}>  $items
     * @param  array<string, mixed>  $options
     * @return array{batch_key: string, created: array<int, EditionPdfSnapshot>, failed: array<int, array{label: string, reason: string}>}
     */
    public function execute(
        FestivalEdition $edition,
        array $items,
        string $versionLabel,
        User $creator,
        array $options = [],
        bool $includeSensitive = false,
        ?string $notes = null,
    ): array {
        @set_time_limit(180);

        $batchKey = Str::uuid()->toString();
        $created = [];
        $failed = [];

        foreach ($items as $item) {
            $reportKey = PdfReportKey::from((string) $item['report_key']);
            $targetId = isset($item['target_id']) && is_numeric($item['target_id']) && (int) $item['target_id'] > 0
                ? (int) $item['target_id']
                : null;

            try {
                $created[] = $this->createSnapshotAction->execute(
                    edition: $edition,
                    reportKey: $reportKey,
                    versionLabel: $versionLabel,
                    creator: $creator,
                    targetId: $targetId,
                    options: $options,
                    includeSensitive: $includeSensitive,
                    notes: $notes,
                    batchKey: $batchKey,
                );
            } catch (Throwable $e) {
                $failed[] = [
                    'label' => $reportKey->label().($targetId !== null ? " (#{$targetId})" : ''),
                    'reason' => $e->getMessage(),
                ];
            }

            gc_collect_cycles();
        }

        return [
            'batch_key' => $batchKey,
            'created' => $created,
            'failed' => $failed,
        ];
    }
}
