<?php

namespace App\Actions\PdfReport;

use App\Models\EditionPdfSnapshot;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DownloadEditionPdfSnapshotAction
{
    public function execute(EditionPdfSnapshot $snapshot, bool $inline = false): StreamedResponse
    {
        $disk = Storage::disk($snapshot->storage_disk);
        abort_unless($disk->exists($snapshot->storage_path), 404, '保存済みのPDFファイルが見つかりません。');

        $disposition = $inline ? 'inline' : 'attachment';
        $safeFallback = preg_replace('/[^\x20-\x7E]/', '_', $snapshot->original_filename) ?: 'snapshot.pdf';
        $safeFallback = str_replace(['"', '\\', "\r", "\n"], '_', $safeFallback);
        $encoded = rawurlencode($snapshot->original_filename);

        return $disk->response($snapshot->storage_path, $snapshot->original_filename, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "{$disposition}; filename=\"{$safeFallback}\"; filename*=UTF-8''{$encoded}",
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
