<?php

namespace App\Actions\VisitorMap;

use App\Models\VisitorMap;
use App\Repositories\Contracts\VisitorMapRepositoryInterface;
use App\Services\VisitorMapPdf\VisitorMapPdfExporterService;

class DownloadVisitorMapPdfAction
{
    public function __construct(
        protected VisitorMapRepositoryInterface $repository,
        protected VisitorMapPdfExporterService $pdfExporter,
    ) {}

    /**
     * @return array{binary: string, filename: string}
     */
    public function execute(VisitorMap $visitorMap): array
    {
        $loaded = $this->repository->loadEditorAggregate($visitorMap);
        $binary = $this->pdfExporter->exportPdf($loaded);

        $safeTitle = preg_replace('/[^\p{L}\p{N}_\-]+/u', '_', (string) $loaded->title) ?: 'visitor_map';
        $filename = $safeTitle.'_'.$loaded->paper_size->value.'_v'.$loaded->id.'.pdf';

        return [
            'binary' => $binary,
            'filename' => $filename,
        ];
    }
}
