<?php

namespace App\Actions\PdfReport;

use App\Enums\PdfReportKey;
use App\Models\EditionPdfSnapshot;
use App\Models\FestivalEdition;
use App\Models\User;
use App\Repositories\Contracts\EditionPdfSnapshotRepositoryInterface;
use App\Services\PdfReportGeneratorService;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class CreateEditionPdfSnapshotAction
{
    public const string STORAGE_DISK = 'local';

    public function __construct(
        protected PdfReportGeneratorService $generatorService,
        protected EditionPdfSnapshotRepositoryInterface $snapshotRepository,
    ) {}

    /**
     * 単一帳票のPDFを生成し、非公開ストレージおよびDBへスナップショット保存する
     *
     * @param  array<string, mixed>  $options
     */
    public function execute(
        FestivalEdition $edition,
        PdfReportKey $reportKey,
        string $versionLabel,
        User $creator,
        ?int $targetId = null,
        array $options = [],
        bool $includeSensitive = false,
        ?string $notes = null,
        ?string $batchKey = null,
    ): EditionPdfSnapshot {
        $result = $this->generatorService->generate(
            key: $reportKey,
            edition: $edition,
            targetId: $targetId,
            options: $options,
            includeSensitive: $includeSensitive,
        );

        $storagePath = sprintf(
            'pdf-snapshots/edition-%d/%04d/%s_%s_%s.pdf',
            $edition->id,
            (int) $edition->year,
            now()->format('Ymd_His'),
            Str::uuid()->toString(),
            $reportKey->value,
        );

        $stored = Storage::disk(self::STORAGE_DISK)->put($storagePath, $result->binary);
        if (! $stored) {
            throw new \RuntimeException('スナップショットPDFファイルの保存に失敗しました。');
        }

        try {
            return $this->snapshotRepository->create([
                'festival_edition_id' => $edition->id,
                'report_key' => $reportKey->value,
                'category' => $reportKey->category()->value,
                'target_type' => $reportKey->targetType(),
                'target_id' => $reportKey->requiresTarget() ? $targetId : null,
                'target_label' => $result->targetLabel,
                'report_title' => $result->reportTitle,
                'version_label' => $versionLabel,
                'batch_key' => $batchKey,
                'generation_options' => $result->generationOptions,
                'storage_disk' => self::STORAGE_DISK,
                'storage_path' => $storagePath,
                'original_filename' => $result->filename,
                'file_size_bytes' => strlen($result->binary),
                'sha256_hash' => hash('sha256', $result->binary),
                'contains_sensitive' => $result->containsSensitive,
                'is_locked' => false,
                'notes' => $notes,
                'created_by' => $creator->id,
            ]);
        } catch (Throwable $e) {
            Storage::disk(self::STORAGE_DISK)->delete($storagePath);
            throw $e;
        }
    }
}
