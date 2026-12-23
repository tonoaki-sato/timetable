<?php

namespace App\Actions\PdfReport;

use App\Models\EditionPdfSnapshot;
use App\Repositories\Contracts\EditionPdfSnapshotRepositoryInterface;
use DomainException;
use Illuminate\Support\Facades\Storage;

class DeleteEditionPdfSnapshotAction
{
    public function __construct(
        protected EditionPdfSnapshotRepositoryInterface $snapshotRepository,
    ) {}

    public function execute(EditionPdfSnapshot $snapshot): void
    {
        if ($snapshot->is_locked) {
            throw new DomainException('確定ロック中のスナップショットは削除できません。ロックを解除してから削除してください。');
        }

        $disk = $snapshot->storage_disk;
        $path = $snapshot->storage_path;

        $this->snapshotRepository->delete($snapshot);

        if ($path !== '' && Storage::disk($disk)->exists($path)) {
            Storage::disk($disk)->delete($path);
        }
    }
}
