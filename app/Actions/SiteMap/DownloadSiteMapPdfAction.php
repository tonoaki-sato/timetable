<?php

namespace App\Actions\SiteMap;

use App\Models\SiteMap;
use App\Services\SiteMapPdfExporterService;
use Illuminate\Http\Response;

class DownloadSiteMapPdfAction
{
    public function __construct(
        protected SiteMapPdfExporterService $pdfExporterService,
    ) {}

    /**
     * 統合白地図図面の A3 ベクターPDF 動的生成ダウンロードレスポンスを返却
     *
     * @param  array<string, mixed>  $options
     */
    public function execute(SiteMap $siteMap, array $options = []): Response
    {
        $siteMap->loadMissing(['festivalEdition', 'siteBaseMap']);
        $pdfBinary = $this->pdfExporterService->exportA3VectorPdf($siteMap, $options);
        $filename = $siteMap->presenter()->pdfFileName();

        return response($pdfBinary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }
}
